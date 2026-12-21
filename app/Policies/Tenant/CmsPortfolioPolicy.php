<?php

declare(strict_types=1);

namespace App\Policies\Tenant;

use App\Enums\TenantFeature;
use App\Models\Tenant\Cms\CmsPortfolio;
use App\Models\Tenant\User as AuthUser;
use App\Policies\Traits\HasRecordRules;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Policy otorisasi modul CMS Portfolio tenant.
 * Wajib memeriksa aktifnya fitur `CMS_PORTFOLIO` terlebih dahulu, mengizinkan role bypass
 * admin/owner tenant, atau memeriksa permission Spatie bagi role kustom.
 */
class CmsPortfolioPolicy
{
    use HandlesAuthorization, HasRecordRules;

    protected function authorizePortfolioAction(AuthUser $authUser, string $permission, ?CmsPortfolio $portfolio = null): bool
    {
        if (! tenant()?->hasFeatureCode(TenantFeature::CMS_PORTFOLIO)) {
            return false;
        }

        $bypassRoles = settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']);
        if ($authUser->hasRole($bypassRoles)) {
            return true;
        }

        return $this->checkOwnership($authUser, $permission, $portfolio);
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'viewAny:cmsPortfolio');
    }

    public function view(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'view:cmsPortfolio', $cmsPortfolio);
    }

    public function create(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'create:cmsPortfolio');
    }

    public function update(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'update:cmsPortfolio', $cmsPortfolio);
    }

    public function delete(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'delete:cmsPortfolio', $cmsPortfolio);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'deleteAny:cmsPortfolio');
    }

    public function restore(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'restore:cmsPortfolio', $cmsPortfolio);
    }

    public function forceDelete(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'forceDelete:cmsPortfolio', $cmsPortfolio);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'forceDeleteAny:cmsPortfolio');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'restoreAny:cmsPortfolio');
    }

    public function replicate(AuthUser $authUser, CmsPortfolio $cmsPortfolio): bool
    {
        return $this->authorizePortfolioAction($authUser, 'replicate:cmsPortfolio', $cmsPortfolio);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $this->authorizePortfolioAction($authUser, 'reorder:cmsPortfolio');
    }
}
