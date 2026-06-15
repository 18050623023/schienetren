<?php

namespace App\Filament\Tenant\Resources\WorkScheduleOverrides\Pages;

use App\Filament\Tenant\Resources\WorkScheduleOverrides\WorkScheduleOverrideResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkScheduleOverride extends CreateRecord
{
    protected static string $resource = WorkScheduleOverrideResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
