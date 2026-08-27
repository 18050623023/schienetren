<?php

namespace App\Filament\Tenant\Resources\Repairs\Tables;

use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;

use App\Enums\RepairStatus;
use App\Models\Tenant\Repair;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\TrashedFilter;

class RepairsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code'),
                TextColumn::make('branch.name'),
                TextColumn::make('client.name'),
                TextColumn::make('receivedBy.name')->label('Diterima Oleh'),
                TextColumn::make('status')
                    ->badge(),
                
                // TextColumn::make('status')
                //     ->badge()
                //     ->colors(RepairStatus::colors()),
            ])
            ->filters([
                TrashedFilter::make(),
                \Filament\Tables\Filters\SelectFilter::make('status')
                    ->options(\App\Enums\RepairStatus::class)
                    ->label('Status'),
            ])
            ->recordActions([
                RestoreAction::make(),
                ForceDeleteAction::make(),
                ViewAction::make()->slideOver(),
                EditAction::make()->slideOver()
                    ->modalWidth('7xl')
                    ->mutateRecordDataUsing(function (array $data, Repair $record): array {
                        $data['multiple_devices'] = $record->repairDevices->count() > 1;
                        $data['add_items'] = $record->repairDevices()->whereHas('repairItems')->exists()
                            || filled($record->invoice_number);
                        return $data;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
