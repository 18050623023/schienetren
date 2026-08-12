<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Attendance;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendancePolicy
{
    use HandlesAuthorization;

    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:attendance');
    }

    public function view(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('view:attendance');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:attendance');
    }

    public function update(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('update:attendance');
    }

    public function delete(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('delete:attendance');
    }

    public function restore(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('restore:attendance');
    }

    public function forceDelete(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('forceDelete:attendance');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:attendance');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:attendance');
    }

    public function replicate(authUser $authUser, Attendance $attendance): bool
    {
        return $authUser->can('replicate:attendance');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:attendance');
    }



    // JANGAN DI HAPUS
    public function approve(authUser $user, Attendance $attendance): bool
    {
        return $attendance->requires_schedule_review
            && $attendance->review_status === 'pending'
            && $user->hasRole(['owner', 'admin', 'super_admin']);
    }

}
