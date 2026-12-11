<?php

namespace App\Filament\Tenant\Resources\Employees\RelationManagers;

use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use App\Filament\Tenant\Resources\WorkSchedules\WorkScheduleResource;
use App\Models\Tenant\EmployeeAssignment;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class EmployeeAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'EmployeeAssignments';

    protected static ?string $relatedResource = EmployeeAssignmentResource::class;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Employee Assignments');
    }

    // #[Override]
    // public function form(Schema $schema): Schema
    // {
    //     return $schema
    //         ->components([

    //         ])
    // }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('roles.name')
                    ->badge()
                    ->label('Role')
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->searchable(),
                TextColumn::make('workSchedule.name')
                    ->label('Work Schedule')
                    ->searchable()
                // ->action(
                //     fn ($record) => WorkScheduleResource::getUrl('view', [
                //         'record' => $record->workSchedule,
                //     ])
                // )
                // ->color('primary')
                // ->url(fn ($record) => WorkScheduleResource::getUrl('view', [
                //     'record' => $record->workSchedule,
                // ]))
                ,
                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->searchable(),
                TextColumn::make('end_date')
                    ->label('End Date')
                    ->placeholder(__('Still Active'))
                    ->searchable(),

            ])
            ->headerActions([
                CreateAction::make()
                    ->createAnother(false)
                    ->before(
                        function (CreateAction $action, array $data) {
                            if (EmployeeAssignment::hasActiveAssignment($this->ownerRecord->id, $data['branch_id'])) {
                                Notification::make()
                                    ->title(__('An active assignment already exists.'))
                                    ->danger()
                                    ->send();
                                $action->halt();
                            }
                        }
                    ),
            ]);
    }
}
