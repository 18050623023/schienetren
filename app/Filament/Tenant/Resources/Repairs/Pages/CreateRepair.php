<?php

namespace App\Filament\Tenant\Resources\Repairs\Pages;

use App\Enums\RepairStatus;
use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Repair;
use App\Services\RepairService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateRepair extends CreateRecord
{
    protected static string $resource = RepairResource::class;


    // protected function mutateFormDataBeforeCreate(array $data): array
    // {
    //     dd($data);

    //     return $data;
    // }

    protected function handleRecordCreation(array $data): Model
    {
        $branch = Branch::find($data['branch_id']);
        return DB::transaction(function () use ($branch, $data) {
            $result = app(RepairService::class)->generateRepairCode($branch, true);

            $data['sequence'] = $result['sequence'];
            $data['code'] = $result['code'];
            $data['status'] = RepairStatus::cases()[0]->value;
            // dd($data);
            return Repair::create($data);
        });
    }
}
