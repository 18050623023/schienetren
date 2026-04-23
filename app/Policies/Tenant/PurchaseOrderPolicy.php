<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\PurchaseOrder;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseOrderPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:purchase_order');
    }

    public function view(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('view:purchase_order');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:purchase_order');
    }

    public function update(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('update:purchase_order');
    }

    public function delete(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('delete:purchase_order');
    }

    public function restore(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('restore:purchase_order');
    }

    public function forceDelete(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('forceDelete:purchase_order');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:purchase_order');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:purchase_order');
    }

    public function replicate(authUser $authUser, PurchaseOrder $purchase_order): bool
    {
        return $authUser->can('replicate:purchase_order');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:purchase_order');
    }

}
