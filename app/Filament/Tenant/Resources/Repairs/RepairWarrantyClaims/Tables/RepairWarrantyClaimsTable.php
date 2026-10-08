<?php

namespace App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RepairWarrantyClaimsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('repairItemWarranty.repairItem.repairDevice.repair.code')
                    ->label('Kode Perbaikan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('repairItemWarranty.repairItem.productVariant.name')
                    ->label('Produk/Servis')
                    ->state(function ($record) {
                        $productName = $record->repairItemWarranty->repairItem->productVariant->product->name ?? '';
                        $variantName = $record->repairItemWarranty->repairItem->productVariant->name ?? '';
                        return trim($productName . ' ' . $variantName);
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('claim_date')
                    ->label('Tanggal Klaim')
                    ->date()
                    ->sortable(),
                TextColumn::make('problems')
                    ->label('Keluhan')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'in_progress' => 'info',
                        'completed' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('handledBy.name')
                    ->label('Ditangani Oleh')
                    ->searchable(),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'Diproses',
                        'completed' => 'Completed',
                        'rejected' => 'Rejected',
                    ])
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
