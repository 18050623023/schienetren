<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Supplier;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:supplier');
    }

    public function view(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('view:supplier');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:supplier');
    }

    public function update(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('update:supplier');
    }

    public function delete(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('delete:supplier');
    }

    public function restore(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('restore:supplier');
    }

    public function forceDelete(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('forceDelete:supplier');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:supplier');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:supplier');
    }

    public function replicate(authUser $authUser, Supplier $supplier): bool
    {
        return $authUser->can('replicate:supplier');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:supplier');
    }

}
