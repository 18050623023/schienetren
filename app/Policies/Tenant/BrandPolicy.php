<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Brand;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class BrandPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:brand');
    }

    public function view(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('view:brand');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:brand');
    }

    public function update(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('update:brand');
    }

    public function delete(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('delete:brand');
    }

    public function restore(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('restore:brand');
    }

    public function forceDelete(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('forceDelete:brand');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:brand');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:brand');
    }

    public function replicate(authUser $authUser, Brand $brand): bool
    {
        return $authUser->can('replicate:brand');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:brand');
    }

}
