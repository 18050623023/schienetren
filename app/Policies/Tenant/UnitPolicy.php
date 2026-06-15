<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Unit;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class UnitPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:unit');
    }

    public function view(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('view:unit');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:unit');
    }

    public function update(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('update:unit');
    }

    public function delete(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('delete:unit');
    }

    public function restore(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('restore:unit');
    }

    public function forceDelete(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('forceDelete:unit');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:unit');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:unit');
    }

    public function replicate(authUser $authUser, Unit $unit): bool
    {
        return $authUser->can('replicate:unit');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:unit');
    }

}
