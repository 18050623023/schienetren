<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Pages;

use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ViewEmployeeAssignment extends ViewRecord
{
    protected static string $resource = EmployeeAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RestoreAction::make(),
            ForceDeleteAction::make(),
            Action::make('editAssignment')
                ->label(__('Edit Assignment'))
                ->icon('heroicon-s-pencil')
                ->requiresConfirmation()
                ->visible(fn () => Auth::user()->hasRole(settingTenant('tenant_bypass_roles', ['owner'])))
                ->modalDescription(fn () => new HtmlString(__(
                    'Even the slightest change will affect attendance history data.<br>'.
                    'For optimal system performance, it is better to create a new Assignment.<br>'.
                    'PLEASE UNDERSTAND THE RISKS!!!'
                )))
                ->modalCancelActionLabel(__('Cancel'))
                ->modalSubmitActionLabel(__('Confirm'))
                ->modalHeading(__('Confirm Edit'))
                ->action(fn () => redirect($this->getResource()::getUrl('edit', ['record' => $this->record]))),
            // EditAction::make()
            //     ->icon('heroicon-s-pencil')
            // ,
        ];
    }
}
