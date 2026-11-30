<?php

namespace Celios\Core\Jobs;

use Celios\Core\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunSystemBackupJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 900;

    public function __construct(
        public bool $onlyDb = true,
        public ?int $triggeredByUserId = null,
    ) {}

    public function uniqueId(): string
    {
        return 'celios-system-backup';
    }

    public function handle(): void
    {
        $lock = Cache::lock('celios_system_backup_running', $this->timeout);

        if (! $lock->get()) {
            Log::info('Skipping overlapping RunSystemBackupJob because another backup is already running.');

            return;
        }

        $params = [
            '--disable-notifications' => true,
        ];

        if ($this->onlyDb) {
            $params['--only-db'] = true;
        }

        try {
            $exitCode = Artisan::call('backup:run', $params);
            $output = trim((string) Artisan::output());

            if ($exitCode !== 0) {
                $errorMessage = $output !== '' ? $output : "backup:run exited with non-zero code {$exitCode}";
                Log::error('System backup job returned non-zero exit code', [
                    'only_db' => $this->onlyDb,
                    'user_id' => $this->triggeredByUserId,
                    'exit_code' => $exitCode,
                    'output' => $errorMessage,
                ]);

                $this->notifyInitiator(false, $errorMessage);
                $this->fail(new \RuntimeException($errorMessage));

                return;
            }

            $this->notifyInitiator(true, $output);
        } catch (\Throwable $e) {
            Log::error('System backup job failed', [
                'only_db' => $this->onlyDb,
                'user_id' => $this->triggeredByUserId,
                'exception' => $e->getMessage(),
            ]);

            $this->notifyInitiator(false, $e->getMessage());
            $this->fail($e);
        } finally {
            $lock->release();
        }
    }

    protected function notifyInitiator(bool $succeeded, string $detail = ''): void
    {
        if (! $this->triggeredByUserId) {
            return;
        }

        $user = User::find($this->triggeredByUserId);
        if (! $user) {
            return;
        }

        try {
            if ($succeeded) {
                Notification::make()
                    ->title($this->onlyDb ? __('backups.db_backup_created') : __('backups.full_backup_created'))
                    ->success()
                    ->sendToDatabase($user);
            } else {
                Notification::make()
                    ->title(__('backups.backup_failed'))
                    ->body(Str::limit($detail ?: __('backups.backup_failed_generic'), 300))
                    ->danger()
                    ->sendToDatabase($user);
            }
        } catch (\Throwable) {
            // Do not fail job if database notification channel is unavailable
        }
    }
}
