<?php

namespace App\Policies\Tenant;

use App\Models\Tenant\User as authUser;
use App\Models\Tenant\SkillSpecialization;
use Illuminate\Auth\Access\Response;
use Illuminate\Auth\Access\HandlesAuthorization;

class SkillSpecializationPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(authUser $authUser): bool
    {
        return $authUser->can('viewAny:skill_specialization');
    }

    public function view(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('view:skill_specialization');
    }

    public function create(authUser $authUser): bool
    {
        return $authUser->can('create:skill_specialization');
    }

    public function update(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('update:skill_specialization');
    }

    public function delete(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('delete:skill_specialization');
    }

    public function restore(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('restore:skill_specialization');
    }

    public function forceDelete(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('forceDelete:skill_specialization');
    }

    public function forceDeleteAny(authUser $authUser): bool
    {
        return $authUser->can('forceDeleteAny:skill_specialization');
    }

    public function restoreAny(authUser $authUser): bool
    {
        return $authUser->can('restoreAny:skill_specialization');
    }

    public function replicate(authUser $authUser, SkillSpecialization $skill_specialization): bool
    {
        return $authUser->can('replicate:skill_specialization');
    }

    public function reorder(authUser $authUser): bool
    {
        return $authUser->can('reorder:skill_specialization');
    }

}
