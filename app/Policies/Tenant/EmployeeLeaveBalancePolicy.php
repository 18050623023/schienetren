<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\EmployeeLeaveBalance;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeLeaveBalancePolicy
{
    use HandlesAuthorization;

    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:employee_leave_balance');
    }

    public function view(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }
        return $authUser->can('view:employee_leave_balance')
            && $employee_leave_balance->employee->user_id === $authUser->id;
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:employee_leave_balance');
    }

    public function update(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('update:employee_leave_balance')
            && $employee_leave_balance->employee->user_id === $authUser->id;
    }

    public function delete(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
         
        return $authUser->can('delete:employee_leave_balance');
    }

    public function restore(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
        return $authUser->can('restore:employee_leave_balance');
    }

    public function forceDelete(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
        return $authUser->can('forceDelete:employee_leave_balance');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:employee_leave_balance');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:employee_leave_balance');
    }

    public function replicate(authUser $authUser, EmployeeLeaveBalance $employee_leave_balance): bool
    {
        return $authUser->can('replicate:employee_leave_balance');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:employee_leave_balance');
    }

}
