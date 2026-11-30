<?php

namespace App\Filament\Tenant\Resources\Roles\Pages;

use App\Filament\Tenant\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }



    // Dipanggil setelah simpan untuk sinkronisasi permissions (non-destruktif terhadap modul yang OFF)
    protected function afterSave(): void
    {
        app(\App\Services\PermissionService::class)->syncRolePermissionsForTenant(
            role: $this->record,
            formPermissions: $this->form->getState()['permissions'] ?? [],
            preserveInactive: true,
        );
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $service = app(\App\Services\PermissionService::class);
        $permissions = $this->record->permissions->pluck('name')->toArray();
        $grouped = [];

        foreach ($permissions as $permission) {
            if (! str_contains($permission, ':') || ! $service->isPermissionNameEnabledForTenant($permission)) {
                continue;
            }
            [$action, $model] = explode(':', $permission, 2);
            $grouped[$model][] = $permission;
        }

        $data['permissions'] = $grouped;

        return $data;
    }


    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Jangan biarkan filament update kolom "permissions"
        unset($data['permissions']);

        return $data;
    }
}
