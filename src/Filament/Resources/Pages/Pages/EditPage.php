<?php

namespace Celios\Core\Filament\Resources\Pages\Pages;

use Celios\Core\Filament\Resources\Pages\PageResource;
use Celios\Core\Models\Page;
use Celios\Core\Services\ContentDuplicator;
use Celios\Core\Services\ModuleManager;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected $listeners = [
        'refreshDraftContent' => 'handleRefreshDraftContent',
    ];

    public function handleRefreshDraftContent(): void
    {
        $this->fillForm();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (empty($data['draft_content']) && ! empty($this->getRecord()->content)) {
            $data['draft_content'] = $this->getRecord()->content;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('visual_builder')
                ->label('Visual Designer (Beta)')
                ->icon('heroicon-o-paint-brush')
                ->color('primary')
                ->visible(fn () => Route::has('admin.visual_builder.edit') && (
                    (auth()->user() && (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('super-admin')))
                    || ModuleManager::isEnabled('visual_builder')
                ))
                ->url(fn () => Route::has('admin.visual_builder.edit')
                    ? route('admin.visual_builder.edit', ['page' => $this->getRecord()->getKey()])
                    : null),

            Action::make('publish')
                ->label(fn () => __('actions.publish'))
                ->icon('heroicon-m-cloud-arrow-up')
                ->color('success')
                ->requiresConfirmation()
                ->hidden(fn () => $this->getRecord()->getAttribute('draft_content') === null)
                ->mountUsing(function (): void {
                    // Validate the page form before opening the confirmation modal so invalid
                    // fields immediately surface notifications, expand collapsed blocks/tabs,
                    // and scroll into view instead of opening a doomed confirmation dialog.
                    $this->form->validate();
                })
                ->action(function (): void {
                    try {
                        // Persist any unsaved builder edits before publishing
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    } catch (ValidationException $exception) {
                        // Close the confirmation modal if validation fails during save so the
                        // user immediately sees and is scrolled to the offending page field.
                        $this->unmountAction(cancelParentActions: false);

                        throw $exception;
                    }

                    /** @var Page $record */
                    $record = $this->getRecord()->fresh();
                    $record->publish(auth()->id());

                    $this->record = $record->fresh();
                    $this->fillForm();

                    Notification::make()
                        ->title(fn () => __('notifications.page_launched'))
                        ->success()
                        ->send();
                }),

            Action::make('save_snapshot')
                ->label(fn () => __('actions.save_snapshot'))
                ->icon('heroicon-o-camera')
                ->color('gray')
                ->form([
                    TextInput::make('note')
                        ->label(fn () => __('fields.snapshot_note'))
                        ->placeholder(fn () => __('fields.snapshot_note_placeholder'))
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    /** @var Page $record */
                    $record = $this->getRecord();
                    $record->createRevision(
                        userId: auth()->id(),
                        note: ! empty($data['note']) ? $data['note'] : __('notifications.manual_snapshot')
                    );

                    Notification::make()
                        ->title(fn () => __('notifications.snapshot_created'))
                        ->success()
                        ->send();
                }),

            Action::make('preview')
                ->label(fn () => __('actions.preview_draft'))
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->openUrlInNewTab()
                ->url(function () {
                    /** @var Page $record */
                    $record = $this->getRecord();
                    $locale = app()->getLocale();
                    $slug = $record->getTranslation('slug', $locale);

                    return url("/{$locale}/{$slug}?preview=true");
                }),

            Action::make('duplicate')
                ->label(fn () => __('actions.duplicate'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var Page $record */
                    $record = $this->getRecord();

                    return ! $record->trashed() && (auth()->user()?->can('create', Page::class) ?? false);
                })
                ->action(function (): void {
                    /** @var Page $record */
                    $record = $this->getRecord();
                    $copy = app(ContentDuplicator::class)->duplicatePage($record);

                    Notification::make()
                        ->title(fn () => __('actions.duplicated_success'))
                        ->success()
                        ->send();

                    $this->redirect(PageResource::getUrl('edit', ['record' => $copy]));
                }),

            RestoreAction::make(),

            DeleteAction::make()
                ->label(fn () => __('actions.delete'))
                ->hidden(function (): bool {
                    /** @var Page $record */
                    $record = $this->getRecord();

                    return $record->isSystem() || $record->trashed();
                }),

            ForceDeleteAction::make()
                ->hidden(function (): bool {
                    /** @var Page $record */
                    $record = $this->getRecord();

                    return $record->isSystem() || ! $record->trashed();
                }),
        ];
    }
}
