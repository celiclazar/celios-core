<?php

namespace Celios\Core\Filament\Resources\Redirects;

use BackedEnum;
use Celios\Core\Filament\Resources\Redirects\Pages\CreateRedirect;
use Celios\Core\Filament\Resources\Redirects\Pages\EditRedirect;
use Celios\Core\Filament\Resources\Redirects\Pages\ListRedirects;
use Celios\Core\Filament\Resources\Redirects\Schemas\RedirectForm;
use Celios\Core\Filament\Resources\Redirects\Tables\RedirectsTable;
use Celios\Core\Models\Redirect;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'source_path';

    public static function getNavigationGroup(): ?string
    {
        return __('sidebar.group_system');
    }

    public static function getNavigationLabel(): string
    {
        return __('sidebar.redirects');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sidebar.redirects');
    }

    public static function getModelLabel(): string
    {
        return __('sidebar.redirect_single');
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Redirect::query()->where('is_active', true)->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }

    public static function form(Schema $schema): Schema
    {
        return RedirectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RedirectsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
