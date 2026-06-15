<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\WorkScheduleOverride;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkScheduleOverridePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:work_schedule_override');
    }

    public function view(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('view:work_schedule_override');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:work_schedule_override');
    }

    public function update(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('update:work_schedule_override');
    }

    public function delete(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('delete:work_schedule_override');
    }

    public function restore(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('restore:work_schedule_override');
    }

    public function forceDelete(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('forceDelete:work_schedule_override');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:work_schedule_override');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:work_schedule_override');
    }

    public function replicate(authUser $authUser, WorkScheduleOverride $work_schedule_override): bool
    {
        return $authUser->can('replicate:work_schedule_override');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:work_schedule_override');
    }

}
