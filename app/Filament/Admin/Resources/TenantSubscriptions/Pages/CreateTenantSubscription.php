<?php

namespace App\Filament\Admin\Resources\TenantSubscriptions\Pages;

use App\Filament\Admin\Resources\TenantSubscriptions\TenantSubscriptionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTenantSubscription extends CreateRecord
{
    protected static string $resource = TenantSubscriptionResource::class;
}
