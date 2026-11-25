<?php

namespace Celios\Core\Jobs;

use Celios\Core\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunSystemBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(
        public bool $onlyDb = true,
        public ?int $triggeredByUserId = null,
    ) {}

    public function handle(): void
    {
        $params = [
            '--disable-notifications' => true,
        ];

        if ($this->onlyDb) {
            $params['--only-db'] = true;
        }

        try {
            $exitCode = Artisan::call('backup:run', $params);
            $output = trim((string) Artisan::output());

            $this->notifyInitiator($exitCode === 0, $output);
        } catch (\Throwable $e) {
            Log::error('System backup job failed', [
                'only_db' => $this->onlyDb,
                'user_id' => $this->triggeredByUserId,
                'exception' => $e->getMessage(),
            ]);

            $this->notifyInitiator(false, $e->getMessage());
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
