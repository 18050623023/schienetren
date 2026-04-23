<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\GoodsReceipts;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsReceiptsPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:goods_receipts');
    }

    public function view(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('view:goods_receipts');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:goods_receipts');
    }

    public function update(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('update:goods_receipts');
    }

    public function delete(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('delete:goods_receipts');
    }

    public function restore(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('restore:goods_receipts');
    }

    public function forceDelete(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('forceDelete:goods_receipts');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:goods_receipts');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:goods_receipts');
    }

    public function replicate(authUser $authUser, GoodsReceipts $goods_receipts): bool
    {
        return $authUser->can('replicate:goods_receipts');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:goods_receipts');
    }

}
