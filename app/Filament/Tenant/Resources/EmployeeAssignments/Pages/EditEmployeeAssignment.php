<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Pages;

use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployeeAssignment extends EditRecord
{
    protected static string $resource = EmployeeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancelEdit')
                ->label(__('Cancel Edit'))
                ->color('gray')
                ->icon('heroicon-o-x-circle')
                ->action(fn () => redirect($this->getResource()::getUrl('view', ['record' => $this->record]))),
            DeleteAction::make()
                ->requiresConfirmation(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
