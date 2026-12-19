<?php

namespace App\Filament\Tenant\Pages\Reports\Concerns;

use App\Models\Tenant\User;
use Illuminate\Support\Facades\Auth;

trait InteractsWithReportBranch
{
    /**
     * Hanya role yang terdaftar di tenant_bypass_roles yang boleh mengganti cabang pada laporan.
     */
    public static function userCanSwitchBranch(?User $user = null): bool
    {
        $user ??= Auth::user();

        return $user instanceof User
            && $user->hasRole((array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']));
    }

    /**
     * Resolve branch_id untuk print/query: role non-bypass selalu dikunci ke cabang aktif di session.
     */
    public static function resolveBranchId(?User $user = null, mixed $requestedBranchId = null): mixed
    {
        $sessionBranchId = session('current_branch_id');

        if (! static::userCanSwitchBranch($user)) {
            return $sessionBranchId;
        }

        return filled($requestedBranchId) ? $requestedBranchId : $sessionBranchId;
    }

    protected function canSwitchBranch(): bool
    {
        return static::userCanSwitchBranch();
    }

    /**
     * Kunci filter branch_id ke cabang aktif di session untuk role non-bypass.
     *
     * @return array<string, mixed>
     */
    protected function resolvedFilters(): array
    {
        $filters = $this->data ?? [];

        if (! $this->canSwitchBranch()) {
            $filters['branch_id'] = session('current_branch_id');
        }

        return $filters;
    }
}
