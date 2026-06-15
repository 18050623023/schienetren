<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\EmployeeRole;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeRolePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:employee_role');
    }

    public function view(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('view:employee_role');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:employee_role');
    }

    public function update(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('update:employee_role');
    }

    public function delete(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('delete:employee_role');
    }

    public function restore(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('restore:employee_role');
    }

    public function forceDelete(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('forceDelete:employee_role');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:employee_role');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:employee_role');
    }

    public function replicate(authUser $authUser, EmployeeRole $employee_role): bool
    {
        return $authUser->can('replicate:employee_role');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:employee_role');
    }

}
