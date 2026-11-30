<?php

declare(strict_types=1);

namespace Celios\Core\Policies;

use Celios\Core\Models\MenuItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MenuItemPolicy
{
    use HandlesAuthorization;

    public function before(AuthUser $authUser, string $ability): ?bool
    {
        if (method_exists($authUser, 'hasRole') && ($authUser->hasRole('super_admin') || $authUser->hasRole('super-admin'))) {
            return true;
        }

        return null;
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Menu') || $authUser->can('ViewAny:Menu');
    }

    public function view(AuthUser $authUser, MenuItem $menuItem): bool
    {
        return $authUser->can('Update:Menu') || $authUser->can('View:Menu');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Menu');
    }

    public function update(AuthUser $authUser, MenuItem $menuItem): bool
    {
        return $authUser->can('Update:Menu');
    }

    public function delete(AuthUser $authUser, MenuItem $menuItem): bool
    {
        return $authUser->can('Update:Menu');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Menu');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Menu');
    }
}
