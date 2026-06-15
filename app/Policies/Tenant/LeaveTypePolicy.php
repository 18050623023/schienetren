<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\LeaveType;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class LeaveTypePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:leave_type');
    }

    public function view(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('view:leave_type');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:leave_type');
    }

    public function update(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('update:leave_type');
    }

    public function delete(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('delete:leave_type');
    }

    public function restore(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('restore:leave_type');
    }

    public function forceDelete(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('forceDelete:leave_type');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:leave_type');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:leave_type');
    }

    public function replicate(authUser $authUser, LeaveType $leave_type): bool
    {
        return $authUser->can('replicate:leave_type');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:leave_type');
    }

}
