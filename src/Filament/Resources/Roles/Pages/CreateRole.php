<?php

declare(strict_types=1);

namespace Celios\Core\Filament\Resources\Roles\Pages;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Celios\Core\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    /**
     * Infrastructure permissions that non-super-admins cannot grant unless they already hold them.
     *
     * @var array<int, string>
     */
    protected const SUPER_ADMIN_ONLY_PERMISSIONS = [
        'View:BackupManager',
        'View:QueueManager',
        'View:CookieSettingsPage',
        'View:ThemeSettingsPage',
        'View:ManageModules',
    ];

    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->filter(fn (mixed $permission): bool => is_string($permission) && $permission !== '')
            ->unique();

        // Discard any permissions that belong to disabled modules
        $activePermissions = FilamentShield::getEntitiesPermissions() ?? [];
        $this->permissions = $this->permissions->filter(fn (string $permission): bool => in_array($permission, $activePermissions, true));

        // Prevent vertical privilege escalation via role creation
        $actor = auth()->user();
        $isSuperAdmin = $actor && method_exists($actor, 'hasAnyRole') && $actor->hasAnyRole(['super_admin', 'super-admin']);
        if (! $isSuperAdmin) {
            $isAdmin = $actor && method_exists($actor, 'hasRole') && $actor->hasRole('admin');
            $this->permissions = $this->permissions->filter(function (string $permission) use ($actor, $isAdmin): bool {
                if (in_array($permission, self::SUPER_ADMIN_ONLY_PERMISSIONS, true)) {
                    return $actor && method_exists($actor, 'can') && $actor->can($permission);
                }

                if (! $isAdmin) {
                    return $actor && method_exists($actor, 'can') && $actor->can($permission);
                }

                return true;
            });
        }

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name']);
    }

    protected function afterCreate(): void
    {
        $permissionModels = collect();
        $this->permissions->each(function (string $permission) use ($permissionModels): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $this->data['guard_name'],
            ]));
        });

        /** @var Role $role */
        $role = $this->getRecord();
        $role->syncPermissions($permissionModels);
    }
}
