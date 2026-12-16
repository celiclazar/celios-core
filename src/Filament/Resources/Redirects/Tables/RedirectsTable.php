<?php

namespace Celios\Core\Filament\Resources\Redirects\Tables;

use Celios\Core\Models\Redirect;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')
                    ->label(fn () => __('redirects.source_path'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->fontFamily('mono'),

                TextColumn::make('target_url')
                    ->label(fn () => __('redirects.target_url'))
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->placeholder('— (410 Gone)')
                    ->fontFamily('mono'),

                TextColumn::make('status_code')
                    ->label(fn () => __('redirects.status_code'))
                    ->badge()
                    ->sortable()
                    ->color(fn (int $state): string => match ($state) {
                        Redirect::STATUS_PERMANENT => 'success',
                        Redirect::STATUS_TEMPORARY => 'warning',
                        Redirect::STATUS_GONE => 'danger',
                        default => 'gray',
                    }),

                IconColumn::make('is_active')
                    ->label(fn () => __('redirects.is_active'))
                    ->boolean()
                    ->sortable(),

                TextColumn::make('is_automatic')
                    ->label(fn () => __('redirects.origin'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('redirects.origin_automatic') : __('redirects.origin_manual'))
                    ->color(fn (bool $state): string => $state ? 'info' : 'gray')
                    ->sortable(),

                TextColumn::make('hits_count')
                    ->label(fn () => __('redirects.hits_count'))
                    ->numeric()
                    ->sortable(),

                TextColumn::make('last_hit_at')
                    ->label(fn () => __('redirects.last_hit_at'))
                    ->since()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->label(fn () => __('fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_code')
                    ->label(fn () => __('redirects.status_code'))
                    ->options(fn (): array => [
                        Redirect::STATUS_PERMANENT => __('redirects.status_301'),
                        Redirect::STATUS_TEMPORARY => __('redirects.status_302'),
                        Redirect::STATUS_GONE => __('redirects.status_410'),
                    ]),

                TernaryFilter::make('is_active')
                    ->label(fn () => __('redirects.is_active')),

                TernaryFilter::make('is_automatic')
                    ->label(fn () => __('redirects.origin_automatic')),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
