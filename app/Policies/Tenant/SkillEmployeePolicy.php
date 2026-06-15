<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\SkillEmployee;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class SkillEmployeePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:skill_employee');
    }

    public function view(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('view:skill_employee');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:skill_employee');
    }

    public function update(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('update:skill_employee');
    }

    public function delete(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('delete:skill_employee');
    }

    public function restore(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('restore:skill_employee');
    }

    public function forceDelete(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('forceDelete:skill_employee');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:skill_employee');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:skill_employee');
    }

    public function replicate(authUser $authUser, SkillEmployee $skill_employee): bool
    {
        return $authUser->can('replicate:skill_employee');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:skill_employee');
    }

}
