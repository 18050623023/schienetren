<?php

namespace App\Policies;

use App\Models\User as authUser;
use App\Models\Tenant;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class TenantPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:tenant');
    }

    public function view(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('view:tenant');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:tenant');
    }

    public function update(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('update:tenant');
    }

    public function delete(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('delete:tenant');
    }

    public function restore(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('restore:tenant');
    }

    public function forceDelete(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('forceDelete:tenant');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:tenant');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:tenant');
    }

    public function replicate(authUser $authUser, Tenant $tenant): bool
    {
        return $authUser->can('replicate:tenant');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:tenant');
    }

}
