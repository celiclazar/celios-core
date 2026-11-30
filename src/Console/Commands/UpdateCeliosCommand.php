<?php

namespace Celios\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class UpdateCeliosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'celios:update
                            {--production : Run full production deployment pipeline (git pull, composer install, assets, migrate, build, optimize)}
                            {--git : Pull latest changes from Git before updating}
                            {--lock : Install from composer.lock (composer install) instead of updating celios/* packages}
                            {--publish : Force re-publish Celios configs and upgrade CSS stubs (preserves project styles below marker)}
                            {--build : Force compile frontend assets (npm run build)}
                            {--no-build : Skip automatic npm run build even when Celios styles changed}
                            {--optimize : Rebuild Laravel and Filament production caches after clearing}
                            {--commit : Automatically git commit and push updated lockfile and resources}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update Celios CMS packages, sync CSS/Filament assets, run migrations, build frontend & refresh caches';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isProduction = (bool) $this->option('production');
        $shouldGitPull = $isProduction || (bool) $this->option('git');
        $useLock = $isProduction || (bool) $this->option('lock');
        $shouldPublish = (bool) $this->option('publish');
        $shouldBuild = $isProduction || (bool) $this->option('build');
        $skipBuild = (bool) $this->option('no-build') && ! $shouldBuild;
        $shouldOptimize = $isProduction || (bool) $this->option('optimize');
        $shouldCommit = (bool) $this->option('commit');

        $this->components->info('Starting Celios CMS Update Pipeline...');

        if ($isProduction) {
            $this->call('down');
        }

        $failed = false;
        $dirtyState = false;

        try {
            // 1. Optional Git Pull (fast-forward only so production never creates unintended merge commits)
            if ($shouldGitPull) {
                $ok = false;
                $this->components->task('Pulling latest changes from Git (fast-forward only)', function () use (&$ok) {
                    $ok = $this->runShellCommand('git pull --ff-only');

                    return $ok;
                });

                if (! $ok) {
                    $failed = true;

                    return Command::FAILURE;
                }
            }

            // 2. Composer Update or Install
            $dirtyState = true;
            $composerOk = false;
            if ($useLock) {
                $composerCmd = $isProduction
                    ? 'composer install --no-dev --optimize-autoloader --no-interaction'
                    : 'composer install --no-interaction';

                $this->components->task('Installing Composer dependencies from lockfile', function () use ($composerCmd, &$composerOk) {
                    $composerOk = $this->runShellCommand($composerCmd);

                    return $composerOk;
                });
            } else {
                $this->components->task('Updating celios/* packages via Composer', function () use (&$composerOk) {
                    $composerOk = $this->runShellCommand('composer update "celios/*" --with-dependencies --no-interaction');

                    return $composerOk;
                });
            }

            if (! $composerOk) {
                $failed = true;

                return Command::FAILURE;
            }

            // All post-composer Artisan steps run in fresh PHP subprocesses so newly
            // updated celios/* code on disk is executed instead of old classes in memory.

            // 3. Optional Config Publishing
            if ($shouldPublish) {
                $ok = false;
                $this->components->task('Publishing Celios configuration files', function () use (&$ok) {
                    $ok = $this->runArtisan(['vendor:publish', '--tag=celios-config', '--force']);

                    return $ok;
                });

                if (! $ok) {
                    $failed = true;
                }
            }

            // 4. Sync Celios CSS entry points, Filament public assets & auto-build frontend
            $assetArgs = ['celios:assets'];
            if ($shouldPublish) {
                $assetArgs[] = '--stubs';
            }
            if ($shouldBuild) {
                $assetArgs[] = '--build';
            } elseif ($skipBuild) {
                $assetArgs[] = '--no-build';
            }

            $assetsResult = $this->runArtisanRaw($assetArgs);
            $assetsOutput = trim($assetsResult->output()."\n".$assetsResult->errorOutput());
            if ($assetsOutput !== '') {
                $this->line($assetsOutput);
            }
            if (! $assetsResult->successful()) {
                $failed = true;
                $this->components->error('Celios asset synchronization failed.');

                return Command::FAILURE;
            }

            // 5. Database Migrations
            $migrateOk = false;
            $this->components->task('Running database migrations', function () use (&$migrateOk) {
                $migrateOk = $this->runArtisan(['migrate', '--force']);

                return $migrateOk;
            });
            if (! $migrateOk) {
                $failed = true;

                return Command::FAILURE;
            }

            // 6. Clear Laravel & Filament Caches (prevents stale Filament resource errors)
            $clearOk = false;
            $this->components->task('Clearing Laravel and Filament caches', function () use (&$clearOk) {
                $clearOk = $this->runArtisan(['optimize:clear'])
                    && $this->runArtisan(['filament:optimize-clear']);

                return $clearOk;
            });
            if (! $clearOk) {
                $failed = true;
            }

            // 7. Optional Production Optimization
            if ($shouldOptimize && ! $failed) {
                $optOk = false;
                $this->components->task('Optimizing Laravel and Filament for production', function () use (&$optOk) {
                    $optOk = $this->runArtisan(['optimize'])
                        && $this->runArtisan(['filament:optimize'])
                        && $this->runArtisan(['queue:restart']);

                    return $optOk;
                });
                if (! $optOk) {
                    $failed = true;
                }
            }

            // 8. Detect legacy hardcoded theme config in host AdminPanelProvider
            $this->checkLegacyAdminPanelProvider();

            // 9. Optional Git Commit & Push (stage only known Celios lockfile/asset entrypoints, never broad config/ or resources/)
            if ($shouldCommit && ! $failed) {
                $commitOk = false;
                $this->components->task('Committing and pushing updated lockfile & Celios assets to Git', function () use (&$commitOk) {
                    $stageTargets = ['composer.lock'];
                    foreach ([
                        'resources/css/celios-admin.css',
                        'resources/css/celios-frontend.css',
                        'resources/css/filament/admin/theme.css',
                    ] as $candidate) {
                        if (File::exists(base_path($candidate))) {
                            $stageTargets[] = $candidate;
                        }
                    }

                    $escapedTargets = implode(' ', array_map('escapeshellarg', $stageTargets));
                    $commitOk = $this->runShellCommand(
                        "git add -- {$escapedTargets} && (git diff --cached --quiet || (git commit -m \"chore(deps): update celios packages\" && git push))"
                    );

                    return $commitOk;
                });
                if (! $commitOk) {
                    $failed = true;
                }
            }
        } catch (\Throwable $e) {
            $failed = true;
            $this->components->error('Unexpected failure during update: '.$e->getMessage());

            return Command::FAILURE;
        } finally {
            if ($isProduction) {
                if ($failed && $dirtyState) {
                    $this->components->error(
                        'Application kept in maintenance mode because deployment failed after modifying code/schema. '
                        .'Resolve the error and run `php artisan up` manually.'
                    );
                } else {
                    $this->call('up');
                }
            }
        }

        if ($failed) {
            $this->newLine();
            $this->components->error('Celios CMS update finished with errors. See output above.');

            return Command::FAILURE;
        }

        $this->newLine();
        $this->components->info('Celios CMS updated successfully!');

        return Command::SUCCESS;
    }

    protected function checkLegacyAdminPanelProvider(): void
    {
        $path = app_path('Providers/Filament/AdminPanelProvider.php');
        if (! File::exists($path)) {
            return;
        }

        $content = File::get($path);
        if (str_contains($content, '$themePalettes')) {
            $this->components->warn(
                'app/Providers/Filament/AdminPanelProvider.php still defines $themePalettes manually. '
                .'CeliosPlugin now manages themes, hooks, and branding automatically — you can thin AdminPanelProvider so future themes apply automatically.'
            );
        }
    }

    /**
     * Run an Artisan command in a fresh PHP subprocess (ensures newly updated vendor code is loaded).
     *
     * @param  array<int, string>  $arguments
     */
    protected function runArtisan(array $arguments): bool
    {
        $result = $this->runArtisanRaw($arguments);

        if (! $result->successful()) {
            $this->newLine();
            $this->components->error('Artisan command failed: artisan '.implode(' ', $arguments));
            $this->line($result->errorOutput() ?: $result->output());

            return false;
        }

        return true;
    }

    /**
     * @param  array<int, string>  $arguments
     */
    protected function runArtisanRaw(array $arguments): ProcessResult
    {
        $cmd = array_merge([PHP_BINARY, base_path('artisan')], $arguments);

        return Process::path(base_path())->timeout(900)->run($cmd);
    }

    /**
     * Run a shell command in the project root directory.
     */
    protected function runShellCommand(string $command): bool
    {
        $result = Process::path(base_path())->timeout(600)->run($command);

        if (! $result->successful()) {
            $this->newLine();
            $this->components->error("Command failed: {$command}");
            $this->line($result->errorOutput() ?: $result->output());

            return false;
        }

        return true;
    }
}
