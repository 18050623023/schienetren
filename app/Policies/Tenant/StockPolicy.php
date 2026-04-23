<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Stock;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:stock');
    }

    public function view(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('view:stock');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:stock');
    }

    public function update(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('update:stock');
    }

    public function delete(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('delete:stock');
    }

    public function restore(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('restore:stock');
    }

    public function forceDelete(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('forceDelete:stock');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:stock');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:stock');
    }

    public function replicate(authUser $authUser, Stock $stock): bool
    {
        return $authUser->can('replicate:stock');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:stock');
    }

}
