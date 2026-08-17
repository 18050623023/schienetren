<?php

namespace App\Filament\Tenant\Resources\StockMovements\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu Mutasi')
                    ->dateTime('d M Y H:i'),
                    
                TextColumn::make('branch.name')
                    ->label('Cabang'),
                    
                // Menampilkan Produk beserta Varian dan SKU-nya
                TextColumn::make('product.name')
                    ->label('Item Barang')
                    ->formatStateUsing(function ($record) {
                        // Jika mutasi ini memiliki varian, gabungkan namanya
                        if ($record->product_variant_id && $record->productVariant) {
                            return $record->product->name . ' - ' . $record->productVariant->name;
                        }
                        return $record->product->name;
                    })
                    ->description(function ($record) {
                        // Tampilkan SKU Varian atau Kode Produk di baris bawah teks
                        return $record->product_variant_id 
                            ? 'SKU: ' . ($record->productVariant->sku ?? '-') 
                            : 'Kode: ' . $record->product->code;
                    })
                    ->searchable(),

                TextColumn::make('direction')
                    ->label('Mutasi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        'adjust' => 'warning',
                    })
                    ->formatStateUsing(fn (string $state) => strtoupper($state)),
                    
                TextColumn::make('quantity')
                    ->label('Qty')
                    ->numeric()
                    ->formatStateUsing(fn ($record) => ($record->direction === 'in' ? '+' : '-') . $record->quantity)
                    ->color(fn ($record) => $record->direction === 'in' ? 'success' : 'danger'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                // EditAction::make(),
                // Menambahkan Action untuk Modal View Detail
                ViewAction::make()
                    ->label('Detail'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
