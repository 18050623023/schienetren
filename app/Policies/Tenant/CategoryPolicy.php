<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Category;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class CategoryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:category');
    }

    public function view(authUser $authUser, Category $category): bool
    {
        return $authUser->can('view:category');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:category');
    }

    public function update(authUser $authUser, Category $category): bool
    {
        return $authUser->can('update:category');
    }

    public function delete(authUser $authUser, Category $category): bool
    {
        return $authUser->can('delete:category');
    }

    public function restore(authUser $authUser, Category $category): bool
    {
        return $authUser->can('restore:category');
    }

    public function forceDelete(authUser $authUser, Category $category): bool
    {
        return $authUser->can('forceDelete:category');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:category');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:category');
    }

    public function replicate(authUser $authUser, Category $category): bool
    {
        return $authUser->can('replicate:category');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:category');
    }

}
