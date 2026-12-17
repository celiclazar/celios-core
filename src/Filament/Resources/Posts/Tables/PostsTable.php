<?php

namespace Celios\Core\Filament\Resources\Posts\Tables;

use Celios\Core\Models\Post;
use Celios\Core\Services\ContentDuplicator;
use Filament\Actions\Action;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('fields.title'))
                    ->state(fn (Post $record): string => $record->displayTitle())
                    ->searchable(),

                TextColumn::make('category.title')
                    ->label(__('blog.category'))
                    ->state(fn (Post $record): string => $record->category
                        ? $record->category->displayTitle()
                        : '-'
                    )
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('author.name')
                    ->label(__('blog.author'))
                    ->toggleable(),

                IconColumn::make('is_published')
                    ->label(__('blog.is_published'))
                    ->boolean(),

                TextColumn::make('published_at')
                    ->label(__('blog.published_at'))
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('views_count')
                    ->label(__('blog.views'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label(__('fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('view_on_site')
                    ->label(__('actions.view'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->openUrlInNewTab()
                    ->hidden(fn (Post $record): bool => $record->trashed())
                    ->url(fn (Post $record): string => $record->getUrl()),
                Action::make('duplicate')
                    ->label(fn () => __('actions.duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->visible(fn (Post $record): bool => ! $record->trashed() && (auth()->user()?->can('create', Post::class) ?? false))
                    ->action(function (Post $record): void {
                        app(ContentDuplicator::class)->duplicatePost($record, auth()->id());

                        Notification::make()
                            ->title(fn () => __('actions.duplicated_success'))
                            ->success()
                            ->send();
                    }),
                RestoreAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
