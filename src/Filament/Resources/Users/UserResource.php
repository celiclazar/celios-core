<?php

namespace Celios\Core\Filament\Resources\Users;

use BackedEnum;
use Celios\Core\Filament\Resources\Users\Pages\CreateUser;
use Celios\Core\Filament\Resources\Users\Pages\EditUser;
use Celios\Core\Filament\Resources\Users\Pages\ListUsers;
use Celios\Core\Filament\Resources\Users\Schemas\UserForm;
use Celios\Core\Filament\Resources\Users\Tables\UsersTable;
use Celios\Core\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('sidebar.group_system');
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();
        if ($user && method_exists($user, 'hasRole') && ! ($user->hasRole('super_admin') || $user->hasRole('super-admin'))) {
            $query->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'super-admin']));
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('sidebar.users');
    }

    public static function getPluralModelLabel(): string
    {
        return __('sidebar.users');
    }

    public static function getModelLabel(): string
    {
        return __('sidebar.user_single');
    }
}
