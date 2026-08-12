<?php

namespace App\Filament\Tenant\Resources\Repairs\Pages;

use App\Filament\Tenant\Resources\Repairs\RepairResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRepair extends EditRecord
{
    protected static string $resource = RepairResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }


     protected function mutateFormDataBeforeFill(array $data): array
    {
        // dd($this->record->repairDevices->count());
        $data['multiple_devices'] = $this->record->repairDevices->count() > 1;
        return $data;
    }
}
