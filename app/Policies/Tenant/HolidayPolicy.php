<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Holiday;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class HolidayPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:holiday');
    }

    public function view(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('view:holiday');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:holiday');
    }

    public function update(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('update:holiday');
    }

    public function delete(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('delete:holiday');
    }

    public function restore(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('restore:holiday');
    }

    public function forceDelete(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('forceDelete:holiday');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:holiday');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:holiday');
    }

    public function replicate(authUser $authUser, Holiday $holiday): bool
    {
        return $authUser->can('replicate:holiday');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:holiday');
    }

}
