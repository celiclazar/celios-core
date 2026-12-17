<?php

namespace Celios\Core\Filament\Resources\Categories\Tables;

use Celios\Core\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('fields.title'))
                    ->state(fn (Category $record): string => $record->displayTitle())
                    ->searchable(),

                TextColumn::make('slug')
                    ->label(__('fields.url_slug'))
                    ->state(fn (Category $record): string => $record->displaySlug())
                    ->searchable(),

                TextColumn::make('parent.title')
                    ->label(__('fields.parent_item'))
                    ->state(fn (Category $record): string => $record->parent
                        ? $record->parent->displayTitle()
                        : __('fields.root_level')
                    )
                    ->badge()
                    ->color(fn (Category $record): string => $record->parent ? 'info' : 'gray'),

                TextColumn::make('posts_count')
                    ->label(__('blog.posts_count'))
                    ->counts('posts')
                    ->badge(),

                IconColumn::make('is_visible')
                    ->label(__('fields.visible_on_site'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label(__('fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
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
                    ->hidden(fn (Category $record): bool => $record->trashed())
                    ->url(fn (Category $record): string => $record->getUrl()),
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
