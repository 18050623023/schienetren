<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RepairTechnicianCommissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'repairTechnicianCommissions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Repair Technician Commissions');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->label('Amount')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('amount')
                    ->label('Amount'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('notes')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('compensationComponent.name')
                    ->label('Commission Type')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Notes')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
