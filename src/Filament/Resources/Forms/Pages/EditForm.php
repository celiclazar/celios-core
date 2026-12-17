<?php

namespace Celios\Core\Filament\Resources\Forms\Pages;

use Celios\Core\Filament\Resources\Forms\FormResource;
use Celios\Core\Models\Form;
use Celios\Core\Services\ContentDuplicator;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditForm extends EditRecord
{
    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('duplicate')
                ->label(fn () => __('actions.duplicate'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var Form $record */
                    $record = $this->getRecord();

                    return ! $record->trashed() && (auth()->user()?->can('create', Form::class) ?? false);
                })
                ->action(function (): void {
                    /** @var Form $record */
                    $record = $this->getRecord();
                    $copy = app(ContentDuplicator::class)->duplicateForm($record);

                    Notification::make()
                        ->title(fn () => __('actions.duplicated_success'))
                        ->success()
                        ->send();

                    $this->redirect(FormResource::getUrl('edit', ['record' => $copy]));
                }),
            RestoreAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
