<?php

namespace Celios\Core\Filament\Pages;

use Carbon\Carbon;
use Celios\Core\Filament\Traits\HasModuleToggle;
use Celios\Core\Jobs\RunSystemBackupJob;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;

class BackupManager extends Page implements HasTable
{
    use HasModuleToggle;
    use Tables\Concerns\InteractsWithTable;

    public const MODULE_KEY = 'backups';

    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-cloud-arrow-up';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('sidebar.group_system');
    }

    protected string $view = 'filament.pages.backup-manager';

    #[Locked]
    public array $backups = [];

    public function mount(): void
    {
        $this->loadBackups();
    }

    protected function getBackupDiskName(): string
    {
        return (string) (config('backup.backup.destination.disks')[0] ?? 'backups');
    }

    protected function getBackupDirectoryName(): string
    {
        $name = trim((string) (config('backup.backup.name') ?? 'Laravel'), "/\\ \t\n\r\0\x0B");

        return $name !== '' ? $name : 'Laravel';
    }

    /**
     * Validates that a backup archive path belongs strictly inside the configured backup directory
     * and ends with .zip, preventing path traversal and arbitrary file read/deletion.
     */
    protected function resolveValidatedBackupPath(string $path): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (
            $normalized === ''
            || str_contains($normalized, "\0")
            || str_contains($normalized, '..')
            || ! str_ends_with(strtolower($normalized), '.zip')
        ) {
            return null;
        }

        $backupDir = $this->getBackupDirectoryName();
        $expectedPrefix = $backupDir.'/';

        if (! str_starts_with($normalized, $expectedPrefix)) {
            return null;
        }

        // Reject nested traversal or empty filename
        $relativeFile = substr($normalized, strlen($expectedPrefix));
        if ($relativeFile === '' || str_contains($relativeFile, '/') || str_starts_with($relativeFile, '.')) {
            return null;
        }

        $diskName = $this->getBackupDiskName();
        $disk = Storage::disk($diskName);

        if (! $disk->exists($normalized)) {
            return null;
        }

        // For local filesystem drivers, verify canonical realpath containment inside the backup directory
        if (config("filesystems.disks.{$diskName}.driver") === 'local') {
            $realBaseDir = realpath($disk->path($backupDir));
            $realTarget = realpath($disk->path($normalized));

            if (
                $realBaseDir === false
                || $realTarget === false
                || ! is_file($realTarget)
                || ! str_starts_with($realTarget, $realBaseDir.DIRECTORY_SEPARATOR)
            ) {
                return null;
            }
        }

        return $normalized;
    }

    public function loadBackups(): void
    {
        $diskName = $this->getBackupDiskName();
        $disk = Storage::disk($diskName);
        $backupName = $this->getBackupDirectoryName();

        $allZipFiles = [];

        try {
            if ($disk->exists($backupName)) {
                $files = $disk->files($backupName);
                foreach ($files as $file) {
                    $validated = $this->resolveValidatedBackupPath((string) $file);
                    if ($validated !== null) {
                        $allZipFiles[$validated] = [
                            'disk' => $diskName,
                            'path' => $validated,
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            // Gracefully catch filesystem read issues
        }

        $this->backups = collect($allZipFiles)
            ->map(function ($item, $path) use ($disk) {
                $sizeInBytes = $disk->exists($item['path']) ? $disk->size($item['path']) : 0;
                $lastMod = $disk->exists($item['path']) ? $disk->lastModified($item['path']) : time();

                $sizeMb = round($sizeInBytes / 1024 / 1024, 2);
                $sizeFormatted = $sizeMb >= 1 ? $sizeMb.' MB' : round($sizeInBytes / 1024, 1).' KB';

                $key = md5($path);

                return [
                    '__key' => $key,
                    'key' => $key,
                    'id' => $key,
                    'name' => basename($path),
                    'size' => $sizeFormatted,
                    'size_bytes' => $sizeInBytes,
                    'date' => date('d.m.Y H:i', $lastMod),
                    'time_ago' => Carbon::createFromTimestamp($lastMod)->diffForHumans(),
                    'raw_date' => $lastMod,
                    'path' => $item['path'],
                ];
            })
            ->sortByDesc('raw_date')
            ->keyBy('id')
            ->toArray();
    }

    public function getStats(): array
    {
        $totalBackups = count($this->backups);
        $totalBytes = collect($this->backups)->sum('size_bytes');
        $totalMb = round($totalBytes / 1024 / 1024, 2);
        $totalSizeFormatted = $totalMb >= 1 ? $totalMb.' MB' : round($totalBytes / 1024, 1).' KB';

        $firstBackup = ! empty($this->backups) ? reset($this->backups) : null;
        $latestBackup = $firstBackup ? ($firstBackup['time_ago'] ?? $firstBackup['date']) : __('backups.no_backups');

        return [
            'total_count' => $totalBackups,
            'total_size' => $totalSizeFormatted,
            'latest' => $latestBackup,
            'disk' => $this->getBackupDiskName(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runDbBackup')
                ->label(__('backups.run_db_backup'))
                ->icon('heroicon-o-circle-stack')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(__('backups.run_db_backup_heading'))
                ->modalDescription(__('backups.run_db_backup_description'))
                ->modalSubmitActionLabel(__('backups.run_db_backup_submit'))
                ->action(fn () => $this->executeBackup(onlyDb: true)),

            Action::make('runFullBackup')
                ->label(__('backups.run_full_backup'))
                ->icon('heroicon-o-archive-box')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('backups.run_full_backup_heading'))
                ->modalDescription(__('backups.run_full_backup_description'))
                ->modalSubmitActionLabel(__('backups.run_full_backup_submit'))
                ->action(fn () => $this->executeBackup(onlyDb: false)),
        ];
    }

    public function executeBackup(bool $onlyDb = true): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            RunSystemBackupJob::dispatch($onlyDb, auth()->id());

            $this->loadBackups();
            $this->dispatch('$refresh');

            $isSyncQueue = config('queue.default') === 'sync';

            Notification::make()
                ->title($isSyncQueue
                    ? ($onlyDb ? __('backups.db_backup_created') : __('backups.full_backup_created'))
                    : __('backups.backup_queued_title'))
                ->body($isSyncQueue ? null : __('backups.backup_queued_body'))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title(__('backups.backup_error_title'))
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): Collection => collect($this->backups))
            ->columns([
                TextColumn::make('name')
                    ->label(__('backups.col_archive_name'))
                    ->icon('heroicon-o-archive-box')
                    ->description(fn (array $record) => $record['time_ago'] ?? null)
                    ->searchable(),

                TextColumn::make('size')
                    ->label(__('backups.col_size'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('date')
                    ->label(__('backups.col_date_time'))
                    ->icon('heroicon-o-calendar'),
            ])
            ->emptyStateHeading(__('backups.empty_heading'))
            ->emptyStateDescription(__('backups.empty_description'))
            ->emptyStateIcon('heroicon-o-cloud-arrow-up')
            ->emptyStateActions([
                Action::make('emptyStateRunBackup')
                    ->label(__('backups.empty_action'))
                    ->icon('heroicon-o-circle-stack')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn () => $this->executeBackup(onlyDb: true)),
            ])
            ->recordActions([
                Action::make('download')
                    ->label(__('backups.download'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(function (array $record) {
                        abort_unless(static::canAccess(), 403);

                        $validatedPath = $this->resolveValidatedBackupPath((string) ($record['path'] ?? ''));

                        if ($validatedPath !== null) {
                            $disk = Storage::disk($this->getBackupDiskName());
                            $safeName = sanitize_header_filename(basename($validatedPath));

                            return $disk->download($validatedPath, $safeName, [
                                'X-Content-Type-Options' => 'nosniff',
                            ]);
                        }

                        Notification::make()
                            ->title(__('backups.file_not_found'))
                            ->body(__('backups.file_not_found_body'))
                            ->danger()
                            ->send();
                    }),

                Action::make('delete')
                    ->label(__('backups.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('backups.delete_heading'))
                    ->modalDescription(__('backups.delete_description'))
                    ->action(function (array $record) {
                        abort_unless(static::canAccess(), 403);

                        $validatedPath = $this->resolveValidatedBackupPath((string) ($record['path'] ?? ''));

                        if ($validatedPath === null) {
                            Notification::make()
                                ->title(__('backups.file_not_found'))
                                ->body(__('backups.file_not_found_body'))
                                ->danger()
                                ->send();

                            return;
                        }

                        Storage::disk($this->getBackupDiskName())->delete($validatedPath);

                        $this->loadBackups();
                        $this->dispatch('$refresh');

                        Notification::make()
                            ->title(__('backups.backup_deleted'))
                            ->success()
                            ->send();
                    }),
            ])
            ->paginated(false);
    }

    public static function getNavigationLabel(): string
    {
        return __('sidebar.backup_manager');
    }

    public function getTitle(): string
    {
        return __('sidebar.backup_manager');
    }
}
