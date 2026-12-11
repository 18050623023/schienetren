<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Tables;

use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\AuditProductAction;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Models\Tenant\Product;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditProductTable
{
    public static function make(Table $table, int $branchId, ?StockOpname $stockOpname): Table
    {
        return $table
            ->query(
                // By design (B14): hanya tampilkan produk yang sudah tercatat di tabel stocks cabang ini.
                Product::query()
                    ->where('type', 'product')
                    ->whereHas('stocks', fn ($q) => $q->where('branch_id', $branchId))
            )
            ->contentGrid([
                'md' => 3,
                'xl' => 4,
            ])
            ->columns([
                Stack::make([
                    TextColumn::make('name')
                        ->searchable()
                        ->state(fn ($record) => trim(implode(' ', array_filter([
                            $record->brand?->name,
                            $record->name,
                        ])))),

                    TextColumn::make('system_qty')
                        ->state(fn ($record) => __('System Qty: :qty', [
                            'qty' => $record->variants
                                ->flatMap(fn ($v) => $v->stocks->where('branch_id', $branchId)
                                )
                                ->sum('stock'),
                        ])
                        ),

                    // Hanya tampilkan Actual Qty dari sesi audit berjalan; jangan fallback ke angka opname lama.
                    TextColumn::make('actual_qty')
                        ->state(function ($record) use ($branchId, $stockOpname) {
                            if ($stockOpname && AuditStockOpnameHelper::isAudited($record, $stockOpname)) {
                                return __('Actual Qty: :qty', [
                                    'qty' => StockOpnameItem::where('branch_id', $branchId)
                                        ->where('product_id', $record->id)
                                        ->where('stock_opname_id', $stockOpname->id)
                                        ->sum('actual_qty'),
                                ]);
                            }

                            return __('Actual Qty: - (Uncounted)');
                        }),
                ]),
            ])
            ->filters([
                // Filter status hitung untuk mendukung Partial / Cycle Count Audit.
                SelectFilter::make('audit_status')
                    ->label(__('Audit Status'))
                    ->visible(fn () => (bool) $stockOpname)
                    ->options([
                        'uncounted' => __('Uncounted'),
                        'counted' => __('Counted'),
                        'discrepancy' => __('Has Discrepancy'),
                    ])
                    ->query(function (Builder $query, array $data) use ($stockOpname): Builder {
                        $value = $data['value'] ?? null;
                        if (! $value || ! $stockOpname) {
                            return $query;
                        }

                        $countedSubquery = StockOpnameItem::query()
                            ->select('product_id')
                            ->where('stock_opname_id', $stockOpname->id);

                        return match ($value) {
                            'uncounted' => $query->whereNotIn('products.id', $countedSubquery),
                            'counted' => $query->whereIn('products.id', $countedSubquery),
                            'discrepancy' => $query->whereIn(
                                'products.id',
                                StockOpnameItem::query()
                                    ->select('product_id')
                                    ->where('stock_opname_id', $stockOpname->id)
                                    ->where('difference', '!=', 0)
                            ),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([

                AuditProductAction::make(
                    branchId: $branchId,
                    stockOpname: $stockOpname,
                ),
            ]);
    }
}
