<?php

namespace App\Filament\Tenant\Resources\SkillEmployees\Pages;

use App\Filament\Tenant\Resources\SkillEmployees\SkillEmployeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSkillEmployees extends ListRecords
{
    protected static string $resource = SkillEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
