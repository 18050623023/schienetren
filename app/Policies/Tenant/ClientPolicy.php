<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\Client;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class ClientPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:client');
    }

    public function view(authUser $authUser, Client $client): bool
    {
        return $authUser->can('view:client');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:client');
    }

    public function update(authUser $authUser, Client $client): bool
    {
        return $authUser->can('update:client');
    }

    public function delete(authUser $authUser, Client $client): bool
    {
        return $authUser->can('delete:client');
    }

    public function restore(authUser $authUser, Client $client): bool
    {
        return $authUser->can('restore:client');
    }

    public function forceDelete(authUser $authUser, Client $client): bool
    {
        return $authUser->can('forceDelete:client');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:client');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:client');
    }

    public function replicate(authUser $authUser, Client $client): bool
    {
        return $authUser->can('replicate:client');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:client');
    }

}
