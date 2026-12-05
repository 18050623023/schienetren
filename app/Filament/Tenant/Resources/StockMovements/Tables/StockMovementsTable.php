<?php

namespace App\Filament\Tenant\Resources\StockMovements\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Movement Time')
                    ->dateTime('d M Y H:i'),

                TextColumn::make('branch.name')
                    ->label('Branch'),

                // Menampilkan Produk beserta Varian dan SKU-nya
                TextColumn::make('product.name')
                    ->label('Item')
                    ->formatStateUsing(function ($record) {
                        // Jika mutasi ini memiliki varian, gabungkan namanya
                        if ($record->product_variant_id && $record->productVariant) {
                            return $record->product->name.' - '.$record->productVariant->name;
                        }

                        return $record->product->name;
                    })
                    ->description(function ($record) {
                        // Tampilkan SKU Varian atau Kode Produk di baris bawah teks
                        return $record->product_variant_id
                            ? __('SKU: :sku', ['sku' => $record->productVariant->sku ?? '-'])
                            : __('Code: :code', ['code' => $record->product->code]);
                    })
                    ->searchable(),

                TextColumn::make('direction')
                    ->label('Movement')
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
                    ->formatStateUsing(fn ($record) => ($record->direction === 'in' ? '+' : '-').$record->quantity)
                    ->color(fn ($record) => $record->direction === 'in' ? 'success' : 'danger'),

                TextColumn::make('source_type')
                    ->label('Source / Document')
                    ->badge()
                    ->formatStateUsing(function ($state) {
                        $base = class_basename($state);

                        return match ($base) {
                            'SaleItem' => __('POS Sale'),
                            'RepairItem' => __('Repair / Service'),
                            'StockOpname' => __('Stock Opname'),
                            'purchase' => __('Goods Receipt (PO)'),
                            'stock_transfer_ship' => __('Outbound Transfer'),
                            'stock_transfer_receive' => __('Inbound Transfer'),
                            'RepairWarrantyClaim' => __('Warranty Claim'),
                            'Product' => __('Opening Balance'),
                            'manual_adjustment' => __('Manual Adjustment'),
                            default => $base ?: '-',
                        };
                    })
                    ->color(function ($state) {
                        $base = class_basename($state);

                        return match ($base) {
                            'SaleItem' => 'info',
                            'RepairItem' => 'warning',
                            'StockOpname' => 'gray',
                            'purchase' => 'success',
                            'stock_transfer_ship' => 'danger',
                            'stock_transfer_receive' => 'info',
                            'RepairWarrantyClaim' => 'danger',
                            'manual_adjustment' => 'warning',
                            default => 'secondary',
                        };
                    })
                    ->description(fn ($record) => $record->note ?: ($record->source_id ? __('Ref ID: #:id', ['id' => $record->source_id]) : null))
                    ->searchable(query: function ($query, string $search) {
                        $query->where(function ($q) use ($search) {
                            $q->where('source_type', 'like', "%{$search}%")
                                ->orWhere('note', 'like', "%{$search}%");
                        });
                    }),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->label('Movement Direction')
                    ->options([
                        'in' => __('In (IN)'),
                        'out' => __('Out (OUT)'),
                        'adjust' => __('Adjustment (ADJUST)'),
                    ]),
                SelectFilter::make('source_type')
                    ->label('Source Type')
                    ->options([
                        'App\Models\Tenant\SaleItem' => __('POS Sale'),
                        'App\Models\Tenant\RepairItem' => __('Repair / Service'),
                        'App\Models\Tenant\StockOpname' => __('Stock Opname'),
                        'purchase' => __('Goods Receipt (PO)'),
                        'stock_transfer_ship' => __('Outbound Transfer'),
                        'stock_transfer_receive' => __('Inbound Transfer'),
                        'App\Models\Tenant\RepairWarrantyClaim' => __('Warranty Claim'),
                    ]),
            ])
            ->recordActions([
                // EditAction::make(),
                // Menambahkan Action untuk Modal View Detail
                ViewAction::make()
                    ->label(__('Detail')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
