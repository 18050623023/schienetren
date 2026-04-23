<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Branch;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class BranchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:branch');
    }

    public function view(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('view:branch');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:branch');
    }

    public function update(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('update:branch');
    }

    public function delete(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('delete:branch');
    }

    public function restore(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('restore:branch');
    }

    public function forceDelete(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('forceDelete:branch');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:branch');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:branch');
    }

    public function replicate(authUser $authUser, Branch $branch): bool
    {
        return $authUser->can('replicate:branch');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:branch');
    }

}
