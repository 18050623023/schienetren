<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Pages;

use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeAssignment extends EditRecord
{
    protected static string $resource = EmployeeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->requiresConfirmation(),
        ];
    }
}
