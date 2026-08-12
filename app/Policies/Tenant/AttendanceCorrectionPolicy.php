<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\AttendanceCorrection;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendanceCorrectionPolicy
{
    use HandlesAuthorization;

    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:attendance_correction');
    }

    public function view(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('view:attendance_correction')
        && $attendance_correction->employeeAssignment->employee->user_id === $authUser->id;
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:attendance_correction');
    }

    public function update(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('update:attendance_correction')
        && $attendance_correction->employeeAssignment->employee->user_id === $authUser->id;
    }

    public function delete(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('delete:attendance_correction')
        && $attendance_correction->employeeAssignment->employee->user_id === $authUser->id;
    }

    public function restore(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('restore:attendance_correction')
        && $attendance_correction->employeeAssignment->employee->user_id === $authUser->id;
    }

    public function forceDelete(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }
        
        return $authUser->can('forceDelete:attendance_correction')
        && $attendance_correction->employeeAssignment->employee->user_id === $authUser->id;
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:attendance_correction');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:attendance_correction');
    }

    public function replicate(authUser $authUser, AttendanceCorrection $attendance_correction): bool
    {
        return $authUser->can('replicate:attendance_correction');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:attendance_correction');
    }

}
