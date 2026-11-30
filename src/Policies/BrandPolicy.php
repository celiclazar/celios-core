<?php

declare(strict_types=1);

namespace Celios\Core\Policies;

use Celios\Core\Models\Brand;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class BrandPolicy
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
        return $authUser->can('ViewAny:Brand');
    }

    public function view(AuthUser $authUser, Brand $brand): bool
    {
        return $authUser->can('View:Brand');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Brand');
    }

    public function update(AuthUser $authUser, Brand $brand): bool
    {
        return $authUser->can('Update:Brand');
    }

    public function delete(AuthUser $authUser, Brand $brand): bool
    {
        if ($brand->is_default) {
            return false;
        }

        return $authUser->can('Delete:Brand');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Brand');
    }

    public function restore(AuthUser $authUser, Brand $brand): bool
    {
        return $authUser->can('Restore:Brand');
    }

    public function forceDelete(AuthUser $authUser, Brand $brand): bool
    {
        if ($brand->is_default) {
            return false;
        }

        return $authUser->can('ForceDelete:Brand');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Brand');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Brand');
    }

    public function replicate(AuthUser $authUser, Brand $brand): bool
    {
        return $authUser->can('Replicate:Brand');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Brand');
    }
}
