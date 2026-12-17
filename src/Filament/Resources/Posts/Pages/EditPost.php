<?php

namespace Celios\Core\Filament\Resources\Posts\Pages;

use Celios\Core\Filament\Resources\Posts\PostResource;
use Celios\Core\Models\Post;
use Celios\Core\Services\ContentDuplicator;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('duplicate')
                ->label(fn () => __('actions.duplicate'))
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var Post $record */
                    $record = $this->getRecord();

                    return ! $record->trashed() && (auth()->user()?->can('create', Post::class) ?? false);
                })
                ->action(function (): void {
                    /** @var Post $record */
                    $record = $this->getRecord();
                    $copy = app(ContentDuplicator::class)->duplicatePost($record, auth()->id());

                    Notification::make()
                        ->title(fn () => __('actions.duplicated_success'))
                        ->success()
                        ->send();

                    $this->redirect(PostResource::getUrl('edit', ['record' => $copy]));
                }),
            RestoreAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
