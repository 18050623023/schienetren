<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Employee;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:employee');
    }

    public function view(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('view:employee');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:employee');
    }

    public function update(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('update:employee');
    }

    public function delete(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('delete:employee');
    }

    public function restore(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('restore:employee');
    }

    public function forceDelete(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('forceDelete:employee');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:employee');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:employee');
    }

    public function replicate(authUser $authUser, Employee $employee): bool
    {
        return $authUser->can('replicate:employee');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:employee');
    }

}
