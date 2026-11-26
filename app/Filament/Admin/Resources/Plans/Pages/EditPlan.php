<?php

namespace App\Filament\Admin\Resources\Plans\Pages;

use App\Filament\Admin\Resources\Plans\PlanResource;
use App\Services\TenantManagerService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlan extends EditRecord
{
    protected static string $resource = PlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->subscriptions()
            ->whereIn('status', ['active', 'in_grace_period'])
            ->each(fn ($subscription) => TenantManagerService::syncSubscriptionFeatures($subscription));
    }
}
