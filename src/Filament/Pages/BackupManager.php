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

    public array $backups = [];

    public function mount(): void
    {
        $this->loadBackups();
    }

    public function loadBackups(): void
    {
        $diskName = config('backup.backup.destination.disks')[0] ?? 'local';
        $disk = Storage::disk($diskName);
        $backupName = config('backup.backup.name') ?? 'Laravel';

        $allZipFiles = [];

        try {
            if ($disk->exists($backupName)) {
                $files = $disk->allFiles($backupName);
                foreach ($files as $file) {
                    if (str_ends_with(strtolower($file), '.zip')) {
                        $allZipFiles[$file] = [
                            'disk' => $diskName,
                            'path' => $file,
                        ];
                    }
                }
            }

            $rootFiles = $disk->allFiles();
            foreach ($rootFiles as $file) {
                if (str_ends_with(strtolower($file), '.zip')) {
                    $allZipFiles[$file] = [
                        'disk' => $diskName,
                        'path' => $file,
                    ];
                }
            }

            $directDirs = [
                storage_path('app/'.$backupName),
                storage_path('app/private/'.$backupName),
                storage_path('app'),
            ];

            foreach ($directDirs as $dir) {
                if (is_dir($dir)) {
                    $found = glob($dir.'/*.zip') ?: [];
                    foreach ($found as $fullPath) {
                        $baseName = basename($fullPath);
                        $relPath = $backupName.'/'.$baseName;
                        if (! isset($allZipFiles[$relPath])) {
                            $allZipFiles[$relPath] = [
                                'disk' => $diskName,
                                'path' => $relPath,
                                'full_path' => $fullPath,
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Gracefully catch filesystem read issues
        }

        $this->backups = collect($allZipFiles)
            ->map(function ($item, $path) use ($disk) {
                $existsOnDisk = $disk->exists($item['path']);
                $sizeInBytes = $existsOnDisk ? $disk->size($item['path']) : (isset($item['full_path']) && file_exists($item['full_path']) ? filesize($item['full_path']) : 0);
                $lastMod = $existsOnDisk ? $disk->lastModified($item['path']) : (isset($item['full_path']) && file_exists($item['full_path']) ? filemtime($item['full_path']) : time());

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
                    'full_path' => $item['full_path'] ?? null,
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
            'disk' => config('backup.backup.destination.disks')[0] ?? 'local',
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

                        $diskName = config('backup.backup.destination.disks')[0] ?? 'local';
                        $disk = Storage::disk($diskName);

                        if ($disk->exists($record['path'])) {
                            return $disk->download($record['path'], $record['name']);
                        }

                        if (! empty($record['full_path']) && file_exists($record['full_path'])) {
                            return response()->download($record['full_path'], $record['name']);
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

                        $diskName = config('backup.backup.destination.disks')[0] ?? 'local';
                        $disk = Storage::disk($diskName);

                        if ($disk->exists($record['path'])) {
                            $disk->delete($record['path']);
                        }

                        if (! empty($record['full_path']) && file_exists($record['full_path'])) {
                            @unlink($record['full_path']);
                        }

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
