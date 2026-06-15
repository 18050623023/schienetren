<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\WorkShift;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkShiftPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:work_shift');
    }

    public function view(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('view:work_shift');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:work_shift');
    }

    public function update(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('update:work_shift');
    }

    public function delete(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('delete:work_shift');
    }

    public function restore(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('restore:work_shift');
    }

    public function forceDelete(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('forceDelete:work_shift');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:work_shift');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:work_shift');
    }

    public function replicate(authUser $authUser, WorkShift $work_shift): bool
    {
        return $authUser->can('replicate:work_shift');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:work_shift');
    }

}
