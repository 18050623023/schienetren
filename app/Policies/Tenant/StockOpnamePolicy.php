<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\StockOpname;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockOpnamePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:stock_opname');
    }

    public function view(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('view:stock_opname');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:stock_opname');
    }

    public function update(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('update:stock_opname');
    }

    public function delete(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('delete:stock_opname');
    }

    public function restore(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('restore:stock_opname');
    }

    public function forceDelete(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('forceDelete:stock_opname');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:stock_opname');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:stock_opname');
    }

    public function replicate(authUser $authUser, StockOpname $stock_opname): bool
    {
        return $authUser->can('replicate:stock_opname');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:stock_opname');
    }

}
