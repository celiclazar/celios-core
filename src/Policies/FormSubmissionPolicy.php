<?php

declare(strict_types=1);

namespace Celios\Core\Policies;

use Celios\Core\Models\FormSubmission;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FormSubmissionPolicy
{
    use HandlesAuthorization;

    public function before(AuthUser $authUser, string $ability): ?bool
    {
        if (method_exists($authUser, 'hasRole') && ($authUser->hasRole('super_admin') || $authUser->hasRole('super-admin'))) {
            return true;
        }

        return null;
    }

    protected function canAccessForm(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        $form = $formSubmission->form;

        return $form === null ? true : $form->canUserViewSubmissions($authUser);
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FormSubmission');
    }

    public function view(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('View:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FormSubmission');
    }

    public function update(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('Update:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function delete(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('Delete:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FormSubmission');
    }

    public function restore(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('Restore:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function forceDelete(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('ForceDelete:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FormSubmission');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FormSubmission');
    }

    public function replicate(AuthUser $authUser, FormSubmission $formSubmission): bool
    {
        if (! $authUser->can('Replicate:FormSubmission')) {
            return false;
        }

        return $this->canAccessForm($authUser, $formSubmission);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FormSubmission');
    }
}
