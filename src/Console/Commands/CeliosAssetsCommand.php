<?php

namespace Celios\Core\Console\Commands;

use Celios\Core\Support\Assets\CeliosAssets;
use Celios\Core\Support\Assets\CssGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class CeliosAssetsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'celios:assets
                            {--stubs : Replace theme.css / app.css with the current Celios stubs (project styles below the marker are kept, old file saved as .bak)}
                            {--build : Always run npm run build}
                            {--no-build : Never run npm run build (only report when a build is needed)}
                            {--check : Only report status; exit with code 1 if anything is outdated}';

    /**
     * @var string
     */
    protected $description = 'Generate Celios CSS entry points, publish Filament assets and rebuild frontend assets when Celios styles changed';

    public function handle(CssGenerator $generator): int
    {
        $check = (bool) $this->option('check');
        $outdated = false;

        // 1. Stubs (project-owned entry files)
        foreach ($generator->stubPaths() as $target => ['path' => $path]) {
            $status = $generator->stubStatus($target);
            $relative = str_replace(base_path().'/', '', $path);

            if ($this->option('stubs') && ! $check) {
                if ($status === 'missing' && $target === CeliosAssets::FRONTEND) {
                    continue;
                }

                $result = $generator->installStub($target);
                $note = $result['preserved']
                    ? 'project styles kept'
                    : ($result['backup'] ? 'previous file saved as '.basename($result['backup']) : 'created');
                $this->components->twoColumnDetail("Stub <fg=green>{$relative}</>", $note);

                continue;
            }

            if ($status === 'ok' || ($status === 'missing' && $target === CeliosAssets::FRONTEND)) {
                continue;
            }

            $outdated = true;
            $reason = match ($status) {
                'missing' => 'missing',
                'unlinked' => "does not @import './celios.css' - Celios styles are NOT loaded",
                default => 'outdated stub version',
            };

            $this->components->warn("{$relative}: {$reason}. Run `php artisan celios:assets --stubs` to fix it.");
        }

        // 2. Generated entry points
        if ($check) {
            foreach ($generator->generatedPaths() as $target => $path) {
                if (File::exists($generator->stubPaths()[$target]['path'])
                    && (! File::exists($path) || File::get($path) !== $generator->render($target))) {
                    $outdated = true;
                    $this->components->warn(str_replace(base_path().'/', '', $path).' is out of date.');
                }
            }
        } else {
            $changed = [];
            $this->components->task('Generating Celios CSS entry points', function () use ($generator, &$changed) {
                $changed = $generator->write();

                return true;
            });

            foreach ($changed as $path) {
                $this->components->twoColumnDetail('  '.str_replace(base_path().'/', '', $path), '<fg=yellow>updated</>');
            }

            // 3. Filament & plugin public assets (fonts, JS for Curator / FullCalendar, etc.)
            $this->components->task('Publishing Filament assets', function () {
                $this->callSilent('filament:assets');

                return true;
            });
        }

        // 4. Frontend build
        $fingerprint = $generator->fingerprint();
        $needsBuild = $fingerprint !== $generator->storedFingerprint()
            || ! File::exists(public_path('build/manifest.json'));

        if ($check) {
            if ($needsBuild) {
                $outdated = true;
                $this->components->warn('Celios styles changed since the last build. Run `npm run build`.');
            }

            if (! $outdated) {
                $this->components->info('Celios assets are up to date.');
            }

            return $outdated ? Command::FAILURE : Command::SUCCESS;
        }

        if ($this->option('build') || ($needsBuild && ! $this->option('no-build'))) {
            if (! File::exists(base_path('package.json'))) {
                $this->components->warn('package.json not found - skipping npm run build.');

                return Command::SUCCESS;
            }

            $ok = false;
            $output = '';

            $this->components->task('Building frontend assets (npm run build)', function () use (&$ok, &$output) {
                $result = Process::path(base_path())->timeout(900)->run('npm run build');
                $ok = $result->successful();
                $output = $result->errorOutput() ?: $result->output();

                return $ok;
            });

            if (! $ok) {
                $this->newLine();
                $this->line($output);
                $this->components->error('npm run build failed. Fix the error above and run `php artisan celios:assets --build`.');

                return Command::FAILURE;
            }

            $generator->storeFingerprint($generator->fingerprint());
        } elseif ($needsBuild) {
            $this->components->warn('Celios styles changed. Run `npm run build` (or `php artisan celios:assets --build`).');
        }

        return Command::SUCCESS;
    }
}
