<?php

namespace Celios\Core\Filament\Resources\Pages;

use BackedEnum;
use Celios\Core\Filament\Resources\Pages\Pages\CreatePage;
use Celios\Core\Filament\Resources\Pages\Pages\EditPage;
use Celios\Core\Filament\Resources\Pages\Pages\ListPages;
use Celios\Core\Filament\Resources\Pages\RelationManagers\RevisionsRelationManager;
use Celios\Core\Filament\Resources\Pages\Schemas\PageForm;
use Celios\Core\Filament\Resources\Pages\Tables\PagesTable;
use Celios\Core\Models\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('sidebar.group_content');
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Page::count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'gray';
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof Page) {
            return null;
        }

        return $record->displayTitle();
    }

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RevisionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('sidebar.pages');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sidebar.pages');
    }

    public static function getModelLabel(): string
    {
        return __('sidebar.page_single');
    }
}
