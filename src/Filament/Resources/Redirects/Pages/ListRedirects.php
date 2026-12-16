<?php

namespace Celios\Core\Filament\Resources\Redirects\Pages;

use Celios\Core\Filament\Resources\Redirects\RedirectResource;
use Celios\Core\Models\Redirect;
use Celios\Core\Services\Redirects\RedirectService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import_csv')
                ->label(fn () => __('redirects.import_csv'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('create', Redirect::class) ?? false)
                ->modalHeading(fn () => __('redirects.import_csv_heading'))
                ->modalDescription(fn () => __('redirects.import_csv_description'))
                ->schema([
                    FileUpload::make('csv_file')
                        ->label(fn () => __('redirects.csv_file'))
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->disk('local')
                        ->directory('temp-redirects')
                        ->maxSize(2048),

                    Textarea::make('csv_text')
                        ->label(fn () => __('redirects.csv_text'))
                        ->placeholder("/old-page,/new-page,301\n/removed-page,,410")
                        ->rows(6),

                    Toggle::make('overwrite_existing')
                        ->label(fn () => __('redirects.overwrite_existing'))
                        ->visible(fn (): bool => auth()->user()?->can('update', new Redirect) ?? false)
                        ->default(false)
                        ->inline(false),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->can('create', Redirect::class), 403);

                    $overwriteExisting = (bool) ($data['overwrite_existing'] ?? false);
                    // Overwriting modifies existing rules, so updating must be allowed too
                    abort_if($overwriteExisting && ! auth()->user()?->can('update', new Redirect), 403);

                    $csvContent = '';
                    $relativePath = $data['csv_file'] ?? null;

                    if (is_string($relativePath) && $relativePath !== '') {
                        $fullPath = Storage::disk('local')->path($relativePath);
                        try {
                            if (is_file($fullPath)) {
                                $csvContent = (string) file_get_contents($fullPath);
                            }
                        } finally {
                            @unlink($fullPath);
                        }
                    } elseif (is_string($data['csv_text'] ?? null)) {
                        $csvContent = $data['csv_text'];
                    }

                    if (trim($csvContent) === '') {
                        Notification::make()
                            ->title(__('redirects.import_empty'))
                            ->warning()
                            ->send();

                        return;
                    }

                    $result = app(RedirectService::class)->importFromCsv(
                        csvContent: $csvContent,
                        overwriteExisting: $overwriteExisting,
                    );

                    $summary = __('redirects.import_summary', [
                        'created' => $result['created'],
                        'updated' => $result['updated'],
                        'skipped' => $result['skipped'],
                    ]);

                    $notification = Notification::make()
                        ->title(__('redirects.import_completed'))
                        ->body($result['errors'] !== []
                            ? $summary."\n".implode("\n", array_slice($result['errors'], 0, 5))
                            : $summary);

                    if ($result['created'] > 0 || $result['updated'] > 0) {
                        $notification->success()->send();
                    } else {
                        $notification->warning()->send();
                    }
                }),

            CreateAction::make(),
        ];
    }
}
