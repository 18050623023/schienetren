<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Pages;

use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use App\Models\Tenant\EmployeeAssignment;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListEmployeeAssignments extends ListRecords
{
    protected static string $resource = EmployeeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false)
                ->before(function (CreateAction $action, array $data) {
                    if (EmployeeAssignment::hasActiveAssignment($data['employee_id'], $data['branch_id'])) {
                        Notification::make()
                            ->title(__('An active assignment already exists.'))
                            ->danger()
                            ->send();
                        $action->halt();
                    }
                }),
            // ->requiresConfirmation()
            // ->modalWidth(Width::FiveExtraLarge)
            // // ->modalHeading('Confirm Initial Stock')
            // // ->modalDescription('test coba')
            // ->modalCancelActionLabel('Cancel')
            // ->modalSubmitActionLabel('Coasdfnfirm')
            // ->action(fn (CreateEmployeeAssignment $livewire) => $livewire->create()),
        ];
    }
}
