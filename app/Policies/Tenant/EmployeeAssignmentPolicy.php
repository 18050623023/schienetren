<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\EmployeeAssignment;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeAssignmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:employee_assignment');
    }

    public function view(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('view:employee_assignment')
        && $employee_assignment->employee->user_id === $authUser->id;
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:employee_assignment');
    }

    public function update(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('update:employee_assignment')
        && $employee_assignment->employee->user_id === $authUser->id;
    }

    public function delete(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('delete:employee_assignment')
        && $employee_assignment->employee->user_id === $authUser->id;
    }

    public function restore(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {
        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('restore:employee_assignment')
        && $employee_assignment->employee->user_id === $authUser->id;
    }

    public function forceDelete(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {

        if ($authUser->hasRole(['owner', 'admin', 'super_admin'])) {
            return true;
        }

        return $authUser->can('forceDelete:employee_assignment')
        && $employee_assignment->employee->user_id === $authUser->id;
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:employee_assignment');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:employee_assignment');
    }

    public function replicate(authUser $authUser, EmployeeAssignment $employee_assignment): bool
    {
        return $authUser->can('replicate:employee_assignment');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:employee_assignment');
    }

}
