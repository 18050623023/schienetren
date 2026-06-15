<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Product;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:product');
    }

    public function view(authUser $authUser, Product $product): bool
    {
        return $authUser->can('view:product');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:product');
    }

    public function update(authUser $authUser, Product $product): bool
    {
        return $authUser->can('update:product');
    }

    public function delete(authUser $authUser, Product $product): bool
    {
        return $authUser->can('delete:product');
    }

    public function restore(authUser $authUser, Product $product): bool
    {
        return $authUser->can('restore:product');
    }

    public function forceDelete(authUser $authUser, Product $product): bool
    {
        return $authUser->can('forceDelete:product');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:product');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:product');
    }

    public function replicate(authUser $authUser, Product $product): bool
    {
        return $authUser->can('replicate:product');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:product');
    }

}
