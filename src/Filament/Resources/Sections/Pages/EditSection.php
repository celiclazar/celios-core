<?php

namespace Celios\Core\Filament\Resources\Sections\Pages;

use Celios\Core\Filament\Resources\Sections\SectionResource;
use Celios\Core\Models\Section;
use Celios\Core\Services\ContentDuplicator;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSection extends EditRecord
{
    protected static string $resource = SectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('duplicate')
                ->label(fn () => __('actions.duplicate'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var Section $record */
                    $record = $this->getRecord();

                    return ! $record->trashed() && (auth()->user()?->can('create', Section::class) ?? false);
                })
                ->action(function (): void {
                    /** @var Section $record */
                    $record = $this->getRecord();
                    $copy = app(ContentDuplicator::class)->duplicateSection($record);

                    Notification::make()
                        ->title(fn () => __('actions.duplicated_success'))
                        ->success()
                        ->send();

                    $this->redirect(SectionResource::getUrl('edit', ['record' => $copy]));
                }),
            RestoreAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
