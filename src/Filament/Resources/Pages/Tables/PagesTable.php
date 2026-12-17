<?php

namespace Celios\Core\Filament\Resources\Pages\Tables;

use Celios\Core\Enums\PageType;
use Celios\Core\Models\Page;
use Celios\Core\Services\ContentDuplicator;
use Celios\Core\Services\ModuleManager;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Route;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(fn () => __('fields.title'))
                    ->state(fn (Page $record): string => $record->displayTitle())
                    ->searchable(),

                TextColumn::make('slug')
                    ->label(fn () => __('fields.url_slug'))
                    ->state(fn (Page $record): string => $record->getNestedSlug())
                    ->searchable(),

                TextColumn::make('parent.title')
                    ->label(fn () => __('fields.parent_page'))
                    ->state(fn (Page $record): string => $record->parent
                        ? $record->parent->displayTitle()
                        : __('fields.root_level')
                    )
                    ->badge()
                    ->color(fn (Page $record): string => $record->parent ? 'info' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('type')
                    ->label(fn () => __('fields.page_type'))
                    ->badge()
                    ->state(fn (Page $record): string => $record->type instanceof PageType ? $record->type->label() : ($record->type ?? 'Standard'))
                    ->color(fn (Page $record): string => $record->type instanceof PageType ? $record->type->badgeColor() : 'gray')
                    ->sortable(),

                IconColumn::make('has_changes')
                    ->label(fn () => __('fields.has_changes'))
                    ->boolean()
                    ->state(fn (Page $record): bool => ! empty($record->draft_content))
                    ->trueIcon('heroicon-o-document-text')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success'),

                TextColumn::make('publishing_status')
                    ->label(fn () => __('fields.publishing_status'))
                    ->badge()
                    ->state(fn (Page $record): string => match ($record->publishingStatus()) {
                        'published' => __('fields.status_published'),
                        'scheduled' => __('fields.status_scheduled'),
                        'expired' => __('fields.status_expired'),
                        default => __('fields.status_hidden'),
                    })
                    ->color(fn (Page $record): string => match ($record->publishingStatus()) {
                        'published' => 'success',
                        'scheduled' => 'warning',
                        'expired' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('published_at')
                    ->label(fn () => __('fields.published_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('unpublished_at')
                    ->label(fn () => __('fields.unpublished_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label(fn () => __('fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label(fn () => __('fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(fn () => __('fields.page_type'))
                    ->options(collect(PageType::cases())->mapWithKeys(fn (PageType $type) => [
                        $type->value => $type->label(),
                    ])),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('visual_builder')
                    ->label('Visual')
                    ->icon('heroicon-o-paint-brush')
                    ->color('primary')
                    ->visible(fn (Page $record) => ! $record->trashed() && Route::has('admin.visual_builder.edit') && (
                        (auth()->user() && (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('super-admin')))
                        || ModuleManager::isEnabled('visual_builder')
                    ))
                    ->url(fn (Page $record): ?string => Route::has('admin.visual_builder.edit')
                        ? route('admin.visual_builder.edit', ['page' => $record->id])
                        : null),

                EditAction::make()
                    ->label(fn () => __('actions.edit')),

                ActionGroup::make([
                    Action::make('preview')
                        ->label(fn () => __('actions.preview'))
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->openUrlInNewTab()
                        ->hidden(fn (Page $record): bool => $record->trashed())
                        ->url(function (Page $record): string {
                            return $record->getUrl(app()->getLocale()).'?preview=true';
                        }),

                    Action::make('publish')
                        ->label(fn () => __('actions.publish'))
                        ->icon('heroicon-m-cloud-arrow-up')
                        ->color('success')
                        ->authorize('update')
                        ->requiresConfirmation()
                        ->hidden(fn (Page $record): bool => $record->trashed() || empty($record->draft_content))
                        ->action(function (Page $record): void {
                            $record->publish(auth()->id());

                            Notification::make()
                                ->title(fn () => __('notifications.page_launched'))
                                ->success()
                                ->send();
                        }),

                    Action::make('duplicate')
                        ->label(fn () => __('actions.duplicate'))
                        ->icon('heroicon-o-document-duplicate')
                        ->color('gray')
                        ->visible(fn (Page $record): bool => ! $record->trashed() && (auth()->user()?->can('create', Page::class) ?? false))
                        ->action(function (Page $record): void {
                            app(ContentDuplicator::class)->duplicatePage($record);

                            Notification::make()
                                ->title(fn () => __('actions.duplicated_success'))
                                ->success()
                                ->send();
                        }),

                    RestoreAction::make(),

                    DeleteAction::make()
                        ->label(fn () => __('actions.delete'))
                        ->hidden(fn (Page $record): bool => $record->isSystem() || $record->trashed()),

                    ForceDeleteAction::make()
                        ->hidden(fn (Page $record): bool => $record->isSystem() || ! $record->trashed()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    DeleteBulkAction::make()
                        ->label(fn () => __('actions.delete_selected'))
                        ->action(function (Collection $records) {
                            $records->reject(fn ($page) => $page instanceof Page && $page->isSystem())->each->delete();
                        }),
                    ForceDeleteBulkAction::make()
                        ->action(function (Collection $records) {
                            $records->reject(fn ($page) => $page instanceof Page && $page->isSystem())->each->forceDelete();
                        }),
                ])->label(fn () => __('actions.bulk_actions')),
            ]);
    }
}
