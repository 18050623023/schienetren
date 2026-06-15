<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\SkillLevel;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class SkillLevelPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:skill_level');
    }

    public function view(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('view:skill_level');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:skill_level');
    }

    public function update(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('update:skill_level');
    }

    public function delete(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('delete:skill_level');
    }

    public function restore(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('restore:skill_level');
    }

    public function forceDelete(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('forceDelete:skill_level');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:skill_level');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:skill_level');
    }

    public function replicate(authUser $authUser, SkillLevel $skill_level): bool
    {
        return $authUser->can('replicate:skill_level');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:skill_level');
    }

}
