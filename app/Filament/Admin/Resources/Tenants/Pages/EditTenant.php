<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Models\User;
use App\Services\Cms\LandingTemplateResolver;
use App\Services\TenantManagerService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected ?array $customFeatures = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            // ForceDeleteAction::make(),
            // RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['custom_features'] = TenantManagerService::getTenantFeatureFormState($this->record);
        $data['landing_template'] = LandingTemplateResolver::normalizeTemplate($this->record->landing_template);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->customFeatures = is_array($data['custom_features'] ?? null)
            ? $data['custom_features']
            : null;
        unset($data['custom_features']);

        // Pastikan hanya role bypass (Admin Central) yang dapat mengubah template landing page
        if (! User::isBypassSubscriptionUser(Auth::user())) {
            unset($data['landing_template']);
        }

        $ownerId = $data['user_id'] ?? $this->record->user_id;
        $owner = $ownerId ? User::find($ownerId) : null;

        if (empty($data['subscription_id']) && ! $owner?->canBypassSubscription()) {
            Notification::make()
                ->title(__('Subscription Required'))
                ->body(__('The tenant owner account is not in the bypass roles (central_bypass_roles), so an active subscription is required.'))
                ->danger()
                ->send();

            throw new Halt;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $tenant = $this->record->fresh(['subscription', 'user']);

        if ($tenant->subscription) {
            TenantManagerService::syncSubscriptionFeatures($tenant->subscription);
        } elseif ($tenant->user?->canBypassSubscription()) {
            TenantManagerService::syncCustomFeatures(
                $tenant,
                $this->customFeatures ?? TenantManagerService::getDefaultBypassFeatures()
            );
        }
    }
}
