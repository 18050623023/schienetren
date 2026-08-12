<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments;

use App\Filament\Tenant\Resources\EmployeeAssignments\Pages\CreateEmployeeAssignment;
use App\Filament\Tenant\Resources\EmployeeAssignments\Pages\EditEmployeeAssignment;
use App\Filament\Tenant\Resources\EmployeeAssignments\Pages\ListEmployeeAssignments;
use App\Filament\Tenant\Resources\EmployeeAssignments\Pages\ViewEmployeeAssignment;
use App\Filament\Tenant\Resources\EmployeeAssignments\Schemas\EmployeeAssignmentForm;
use App\Filament\Tenant\Resources\EmployeeAssignments\Tables\EmployeeAssignmentsTable;
use App\Filament\Tenant\Resources\EmployeeAssignments\RelationManagers\CompensationPackagesRelationManager;
use App\Models\Tenant\EmployeeAssignment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeAssignmentResource extends Resource
{
    protected static ?string $model = EmployeeAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Employee Assignment';

    protected static string|UnitEnum|null $navigationGroup = 'Employees';

    public static function form(Schema $schema): Schema
    {
        return EmployeeAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeAssignmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CompensationPackagesRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeAssignments::route('/'),
            'view' => ViewEmployeeAssignment::route('/{record}'),
            // 'create' => CreateEmployeeAssignment::route('/create'),
            'edit' => EditEmployeeAssignment::route('/{record}/edit'),
        ];
    }
}
