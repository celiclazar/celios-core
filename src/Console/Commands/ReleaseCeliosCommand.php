<?php

namespace Celios\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class ReleaseCeliosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'celios:release
                            {tag? : Release tag version (e.g. v1.2.0). Auto-increments patch version if omitted}
                            {--package=* : Specific package(s) to release (core, crm, payment, appointments, visual-builder). Releases all if omitted}
                            {--message= : Optional annotated tag message}
                            {--allow-dirty : Allow releasing even if uncommitted changes exist in target packages}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Split monorepo packages (core, crm, payment, appointments, visual-builder) and push release tags to GitHub';

    /**
     * Package definitions for subtree splitting.
     *
     * @var array<string, array{prefix: string, repo: string, branch: string}>
     */
    protected array $packages = [
        'core' => [
            'prefix' => 'packages/core',
            'repo' => 'git@github.com:celiclazar/celios-core.git',
            'branch' => 'main',
        ],
        'crm' => [
            'prefix' => 'packages/crm',
            'repo' => 'git@github.com:celiclazar/celios-crm.git',
            'branch' => 'master',
        ],
        'payment' => [
            'prefix' => 'packages/payment',
            'repo' => 'git@github.com:celiclazar/celios-payment.git',
            'branch' => 'main',
        ],
        'appointments' => [
            'prefix' => 'packages/appointments',
            'repo' => 'git@github.com:celiclazar/celios-appointments.git',
            'branch' => 'main',
        ],
        'visual-builder' => [
            'prefix' => 'packages/visual-builder',
            'repo' => 'git@github.com:celiclazar/celios-visual-builder.git',
            'branch' => 'master',
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! File::isDirectory(base_path('packages/core'))) {
            $this->components->error('This command can only be run inside the Celios monorepo (packages/core not found).');

            return Command::FAILURE;
        }

        $selectedPackages = $this->option('package');
        $targets = empty($selectedPackages)
            ? $this->packages
            : array_intersect_key($this->packages, array_flip($selectedPackages));

        if (empty($targets)) {
            $available = implode(', ', array_keys($this->packages));
            $this->components->error("No valid packages selected. Available: {$available}.");

            return Command::FAILURE;
        }

        // Guard against releasing stale HEAD while edits remain uncommitted in target packages
        if (! $this->option('allow-dirty')) {
            $dirtyPaths = $this->findDirtyPackageChanges($targets);
            if ($dirtyPaths !== []) {
                $this->components->error('Uncommitted changes detected in target packages. Commit them before running celios:release (or pass --allow-dirty):');
                foreach ($dirtyPaths as $line) {
                    $this->line("  {$line}");
                }

                return Command::FAILURE;
            }
        }

        $tag = $this->argument('tag') ?: $this->detectNextTag();
        if (! str_starts_with($tag, 'v')) {
            $tag = 'v'.$tag;
        }

        $this->components->info("Releasing Celios CMS [{$tag}]...");

        // 1. Tag and push monorepo
        $message = $this->option('message') ?: "Release {$tag}";
        $tagged = false;
        $this->components->task("Tagging monorepo with {$tag}", function () use ($tag, $message, &$tagged) {
            if (! $this->runShell("git tag -f -a {$tag} -m ".escapeshellarg($message))) {
                return false;
            }

            $tagged = $this->runShell("git push origin {$tag} --force");

            return $tagged;
        });

        if (! $tagged) {
            return Command::FAILURE;
        }

        // 2. Subtree split & push each package (using direct commit SHA, no stale split-* branches)
        $allSucceeded = true;

        foreach ($targets as $name => $config) {
            if (! File::isDirectory(base_path($config['prefix']))) {
                continue;
            }

            $ok = false;
            $this->components->task("Splitting and pushing [celios/{$name}] ({$tag})", function () use ($config, $tag, &$ok) {
                $splitResult = Process::path(base_path())->timeout(600)->run("git subtree split --prefix={$config['prefix']}");

                if (! $splitResult->successful()) {
                    $this->newLine();
                    $this->components->error("Failed: git subtree split --prefix={$config['prefix']}");
                    $this->line($splitResult->errorOutput() ?: $splitResult->output());

                    return false;
                }

                $sha = trim($splitResult->output());
                if ($sha === '') {
                    $this->newLine();
                    $this->components->error("Empty commit SHA returned for {$config['prefix']}");

                    return false;
                }

                $pushedBranch = $this->runShell("git push {$config['repo']} {$sha}:refs/heads/{$config['branch']} --force");
                $pushedTag = $this->runShell("git push {$config['repo']} {$sha}:refs/tags/{$tag} --force");

                $ok = $pushedBranch && $pushedTag;

                return $ok;
            });

            if (! $ok) {
                $allSucceeded = false;
            }
        }

        if (! $allSucceeded) {
            $this->components->error("One or more packages failed to release for [{$tag}].");

            return Command::FAILURE;
        }

        $this->newLine();
        $this->components->info("Release [{$tag}] published! Run 'php artisan celios:update' in celios-starter or client projects.");

        return Command::SUCCESS;
    }

    /**
     * @param  array<string, array{prefix: string, repo: string, branch: string}>  $targets
     * @return array<int, string>
     */
    protected function findDirtyPackageChanges(array $targets): array
    {
        $prefixes = array_map(fn (array $config) => escapeshellarg($config['prefix']), $targets);
        $result = Process::path(base_path())->run('git status --porcelain -- '.implode(' ', $prefixes));

        if (! $result->successful()) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode("\n", $result->output()))));
    }

    /**
     * Auto-detect the next patch version from git tags.
     */
    protected function detectNextTag(): string
    {
        $result = Process::path(base_path())->run('git tag -l "v*" --sort=-v:refname');
        $lines = array_filter(array_map('trim', explode("\n", $result->output())));
        $latest = reset($lines) ?: 'v1.0.0';

        if (preg_match('/^v(\d+)\.(\d+)\.(\d+)$/', $latest, $matches)) {
            $nextPatch = ((int) $matches[3]) + 1;

            return "v{$matches[1]}.{$matches[2]}.{$nextPatch}";
        }

        return 'v1.0.5';
    }

    /**
     * Execute a shell command.
     */
    protected function runShell(string $command): bool
    {
        $result = Process::path(base_path())->timeout(600)->run($command);

        if (! $result->successful()) {
            $this->newLine();
            $this->components->error("Failed: {$command}");
            $this->line($result->errorOutput() ?: $result->output());

            return false;
        }

        return true;
    }
}
