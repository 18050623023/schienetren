<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\WorkSchedule;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkSchedulePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:work_schedule');
    }

    public function view(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('view:work_schedule');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:work_schedule');
    }

    public function update(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('update:work_schedule');
    }

    public function delete(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('delete:work_schedule');
    }

    public function restore(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('restore:work_schedule');
    }

    public function forceDelete(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('forceDelete:work_schedule');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:work_schedule');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:work_schedule');
    }

    public function replicate(authUser $authUser, WorkSchedule $work_schedule): bool
    {
        return $authUser->can('replicate:work_schedule');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:work_schedule');
    }

}
