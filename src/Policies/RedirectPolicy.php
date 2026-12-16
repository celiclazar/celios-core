<?php

declare(strict_types=1);

namespace Celios\Core\Policies;

use Celios\Core\Models\Redirect;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class RedirectPolicy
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
        return $authUser->can('ViewAny:Redirect');
    }

    public function view(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('View:Redirect');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Redirect');
    }

    public function update(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('Update:Redirect');
    }

    public function delete(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('Delete:Redirect');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Redirect');
    }

    public function restore(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('Restore:Redirect');
    }

    public function forceDelete(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('ForceDelete:Redirect');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Redirect');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Redirect');
    }

    public function replicate(AuthUser $authUser, Redirect $redirect): bool
    {
        return $authUser->can('Replicate:Redirect');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Redirect');
    }
}
