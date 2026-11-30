<?php

namespace App\Filament\Tenant\Resources\Roles\Pages;

use App\Filament\Tenant\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;


    protected function afterCreate(): void
    {
        $this->syncPermissions();
    }

    private function syncPermissions()
    {
        app(\App\Services\PermissionService::class)->syncRolePermissionsForTenant(
            role: $this->record,
            formPermissions: $this->data['permissions'] ?? [],
            preserveInactive: false,
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
