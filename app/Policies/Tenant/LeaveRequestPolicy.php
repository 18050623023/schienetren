<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\LeaveRequest;
use App\Models\Tenant\User as authUser;
use Illuminate\Auth\Access\HandlesAuthorization;

class LeaveRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:leave_request');
    }

    public function view(authUser $authUser, LeaveRequest $leave_request): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('view:leave_request')
        && $leave_request->employee->user_id === $authUser->id;
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:leave_request');
    }

    public function update(authUser $authUser, LeaveRequest $leave_request): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('update:leave_request')
        && $leave_request->employee->user_id === $authUser->id;
    }

    public function delete(authUser $authUser, LeaveRequest $leave_request): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('delete:leave_request')
        && $leave_request->employee->user_id === $authUser->id;
    }

    public function restore(authUser $authUser, LeaveRequest $leave_request): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('restore:leave_request')
        && $leave_request->employee->user_id === $authUser->id;
    }

    public function forceDelete(authUser $authUser, LeaveRequest $leave_request): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('forceDelete:leave_request')
        && $leave_request->employee->user_id === $authUser->id;
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:leave_request');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:leave_request');
    }

    public function replicate(authUser $authUser, LeaveRequest $leave_request): bool
    {
        return $authUser->can('replicate:leave_request');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:leave_request');
    }


    // JANGAN DI HAPUS
    public function approve(authUser $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->status === 'pending'
            && $user->hasRole(['owner', 'admin', 'super_admin']);
    }
}
