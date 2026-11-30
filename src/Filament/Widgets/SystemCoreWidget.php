<?php

namespace Celios\Core\Filament\Widgets;

use Carbon\Carbon;
use Celios\Core\Filament\Traits\HasWidgetToggle;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class SystemCoreWidget extends Widget
{
    use HasWidgetToggle;

    protected string $view = 'filament.widgets.system-core-widget';

    protected int|string|array $columnSpan = [
        'default' => 12,
        'lg' => 4,
    ];

    protected static ?int $sort = 5;

    protected function getViewData(): array
    {
        $backupStatus = 'Nema kreiranih kopija';
        try {
            $diskName = config('backup.backup.destination.disks')[0] ?? 'backups';
            $disk = Storage::disk($diskName);
            $backupName = trim((string) (config('backup.backup.name') ?? 'Laravel'), "/\\ \t\n\r\0\x0B") ?: 'Laravel';

            $files = $disk->exists($backupName)
                ? collect($disk->files($backupName))->filter(fn ($p) => str_ends_with(strtolower((string) $p), '.zip'))->all()
                : [];

            if (! empty($files)) {
                $latestTime = 0;
                foreach ($files as $f) {
                    $latestTime = max($latestTime, $disk->lastModified($f));
                }
                if ($latestTime > 0) {
                    $backupStatus = Carbon::createFromTimestamp($latestTime)->diffForHumans();
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }

        $dbDriver = config('database.default');
        $dbLabel = match ($dbDriver) {
            'mysql' => 'MySQL 8.0',
            'pgsql' => 'PostgreSQL 16',
            'sqlite' => 'SQLite 3',
            default => ucfirst((string) $dbDriver),
        };

        return [
            'cmsVersion' => 'Celios v1.4.2',
            'adminPlatform' => 'Filament v3.2.115',
            'backend' => 'Laravel '.App::version().' (PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.')',
            'database' => $dbLabel,
            'activeTheme' => 'Svetla (Light Minimal)',
            'backupStatus' => $backupStatus,
        ];
    }
}
