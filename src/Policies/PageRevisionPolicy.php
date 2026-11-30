<?php

declare(strict_types=1);

namespace Celios\Core\Policies;

use Celios\Core\Models\PageRevision;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PageRevisionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Page') || $authUser->can('View:Page');
    }

    public function view(AuthUser $authUser, PageRevision $revision): bool
    {
        return $authUser->can('View:Page') || $authUser->can('Update:Page');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Page');
    }

    public function update(AuthUser $authUser, PageRevision $revision): bool
    {
        return $authUser->can('Update:Page');
    }

    public function delete(AuthUser $authUser, PageRevision $revision): bool
    {
        return $authUser->can('Update:Page') || $authUser->can('Delete:Page');
    }
}
