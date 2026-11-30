<?php

namespace Celios\Core\Filament\Resources\Forms\Pages;

use Celios\Core\Filament\Resources\Forms\FormSubmissionResource;
use Celios\Core\Models\FormSubmission;
use Celios\Core\Services\ModuleRegistry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * @property FormSubmission $record
 */
class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...ModuleRegistry::resolveFormSubmissionHeaderActions(fn (): FormSubmission => $this->record),

            Action::make('toggle_read')
                ->label(fn () => $this->record->is_read ? __('forms.mark_as_unread') : __('forms.mark_as_read'))
                ->icon(fn () => $this->record->is_read ? 'heroicon-o-envelope' : 'heroicon-o-check-circle')
                ->color(fn () => $this->record->is_read ? 'warning' : 'success')
                ->authorize('update')
                ->action(function () {
                    $this->record->update(['is_read' => ! $this->record->is_read]);
                    $this->record->refresh();
                }),

            DeleteAction::make(),
        ];
    }
}
