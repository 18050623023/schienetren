<?php

namespace App\Filament\Tenant\Resources\Stocks\Actions;

use App\Filament\Tenant\Resources\Sales\SaleResource;
use App\Filament\Tenant\Resources\StockTransfers\StockTransferResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Sale;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockTransfer;
use App\Services\Stock\StockAdjustmentService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\HtmlString;

class AdjustStockAction
{
    /**
     * Action untuk tombol pada setiap baris/kartu Stock.
     */
    public static function make(string $name = 'adjust_stock'): Action
    {
        return Action::make($name)
            ->label(__('Adjust Stock'))
            ->icon('heroicon-o-adjustments-horizontal')
            ->color('warning')
            ->modalHeading(fn (Stock $record) => __('Stock Adjustment: :product', ['product' => $record->product->name]))
            ->modalDescription(fn (Stock $record) => new HtmlString(
                '<strong>'.__('Branch').':</strong> '.($record->branch->name ?? '-').
                ' &bull; <strong>'.__('Variant').':</strong> '.($record->productVariant->name ?? '-').
                ' &bull; <strong>'.__('Current Stock').':</strong> '.$record->stock.' '.($record->product->unit->name ?? 'Pcs')
            ))
            ->modalWidth('lg')
            ->fillForm(fn (Stock $record): array => [
                'direction' => 'out',
                'quantity' => 1,
                'reason' => 'Barang Rusak / Pecah',
                'note' => '',
                'selected_serials' => [],
                'new_serials' => [],
            ])
            ->schema(fn (Stock $record): array => [
                Radio::make('direction')
                    ->label('Adjustment Type')
                    ->options([
                        'out' => __('Decrease / Stock Out (-)'),
                        'in' => __('Increase / Stock In (+)'),
                    ])
                    ->default('out')
                    ->inline()
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('reason', $state === 'out' ? 'Barang Rusak / Pecah' : 'Pembelian Kas Eceran')
                    ),

                TextInput::make('quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->required()
                    ->live()
                    ->helperText(function (callable $get) use ($record) {
                        $unit = $record->product->unit->name ?? 'Pcs';
                        if ($get('direction') === 'out') {
                            return __('Maximum deduction: :stock :unit', ['stock' => $record->stock, 'unit' => $unit]);
                        }

                        return __('Stock will be added to the branch balance');
                    }),

                Select::make('reason')
                    ->label('Adjustment Reason')
                    ->options(fn (callable $get) => $get('direction') === 'out' ? [
                        'Barang Rusak / Pecah' => __('Damaged / Broken Goods'),
                        'Barang Hilang / Selisih' => __('Lost / Discrepancy'),
                        'Kadaluarsa / Tidak Layak Jual' => __('Expired / Unsellable'),
                        'Pemakaian Internal Bengkel' => __('Internal Workshop Usage'),
                        'Koreksi Fisik Kurang' => __('Physical Count Shortage'),
                        'Lainnya' => __('Other'),
                    ] : [
                        'Pembelian Kas Eceran' => __('Retail Cash Purchase'),
                        'Koreksi Fisik Lebih' => __('Physical Count Surplus'),
                        'Barang Ditemukan Kembali' => __('Recovered Goods'),
                        'Retur Pelanggan Manual' => __('Manual Customer Return'),
                        'Lainnya' => __('Other'),
                    ])
                    ->required(),

                Textarea::make('note')
                    ->label('Additional Notes (Optional)')
                    ->placeholder(__('Technician or cashier details...'))
                    ->rows(2),

                // Penanganan Serial untuk Direction 'out'
                Select::make('selected_serials')
                    ->label('Select Serial Numbers to Deduct')
                    ->multiple()
                    ->visible(fn (callable $get) => $record->product->has_sn && $get('direction') === 'out')
                    ->options(fn () => ProductSerial::where('branch_id', $record->branch_id)
                        ->where('product_variant_id', $record->product_variant_id)
                        ->where('status', 'available')
                        ->pluck('serial_number', 'id')
                        ->toArray())
                    ->required(fn (callable $get) => $record->product->has_sn && $get('direction') === 'out')
                    ->helperText(fn (callable $get) => __('Select exactly :count serial number(s).', ['count' => $get('quantity') ?: 1])),

                // Penanganan Serial untuk Direction 'in'
                TagsInput::make('new_serials')
                    ->label('Register New Serial Numbers')
                    ->visible(fn (callable $get) => $record->product->has_sn && $get('direction') === 'in')
                    ->placeholder(__('Type serial number and press Enter'))
                    ->required(fn (callable $get) => $record->product->has_sn && $get('direction') === 'in')
                    ->helperText(fn (callable $get) => __('Enter exactly :count serial number(s).', ['count' => $get('quantity') ?: 1])),
            ])
            ->action(function (array $data, Stock $record) {
                try {
                    $service = app(StockAdjustmentService::class);
                    $newStock = $service->adjust(
                        branchId: $record->branch_id,
                        productId: $record->product_id,
                        variantId: $record->product_variant_id,
                        direction: $data['direction'],
                        quantity: (int) $data['quantity'],
                        reason: $data['reason'],
                        note: $data['note'] ?? null,
                        selectedSerialIds: $data['selected_serials'] ?? [],
                        newSerialNumbers: $data['new_serials'] ?? []
                    );

                    $sign = $data['direction'] === 'in' ? '+' : '-';
                    $unit = $record->product->unit->name ?? 'Pcs';

                    Notification::make()
                        ->title(__('Stock Adjusted Successfully'))
                        ->body(__('Change: :sign:quantity :unit. Current stock balance: :stock :unit.', [
                            'sign' => $sign,
                            'quantity' => $data['quantity'],
                            'unit' => $unit,
                            'stock' => $newStock->stock,
                        ]))
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    static::notifyAdjustmentFailure($e, (int) $record->branch_id);

                    throw new Halt;
                }
            });
    }

    /**
     * Action untuk Header Tabel StocksTable (menyesuaikan item apa pun dari master katalog).
     */
    public static function makeHeaderAction(string $name = 'adjust_stock_header'): Action
    {
        return Action::make($name)
            ->label(__('Stock Adjustment'))
            ->icon('heroicon-o-plus-circle')
            ->color('primary')
            ->modalHeading(__('Manual Stock Adjustment'))
            ->modalDescription(__('Add or deduct product stock balance incidentally.'))
            ->modalWidth('lg')
            ->fillForm(fn (): array => [
                'branch_id' => session('current_branch_id') ?: Branch::where('is_active', true)->first()?->id,
                'direction' => 'in',
                'quantity' => 1,
                'reason' => 'Pembelian Kas Eceran',
                'note' => '',
                'selected_serials' => [],
                'new_serials' => [],
            ])
            ->schema([
                Select::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::where('is_active', true)->pluck('name', 'id')->toArray())
                    ->default(fn () => session('current_branch_id') ?: Branch::where('is_active', true)->first()?->id)
                    ->required()
                    ->live(),

                Select::make('product_id')
                    ->label('Product')
                    ->options(fn () => Product::where('type', 'product')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        $product = Product::find($state);
                        $defaultVariant = $product?->variants()->first();
                        $set('product_variant_id', $defaultVariant?->id);
                    }),

                Select::make('product_variant_id')
                    ->label('Product Variant')
                    ->options(function (callable $get) {
                        $productId = $get('product_id');
                        if (! $productId) {
                            return [];
                        }

                        return ProductVariant::where('product_id', $productId)->pluck('name', 'id')->toArray();
                    })
                    ->visible(function (callable $get) {
                        $productId = $get('product_id');
                        if (! $productId) {
                            return false;
                        }

                        return ProductVariant::where('product_id', $productId)->whereNotNull('name')->count() > 1;
                    })
                    ->live(),

                TextEntry::make('current_stock_info')
                    ->label('Current Stock Information')
                    ->state(function (callable $get) {
                        $branchId = $get('branch_id');
                        $productId = $get('product_id');
                        $variantId = $get('product_variant_id');

                        if (! $branchId || ! $productId) {
                            return __('Please select a branch and product first.');
                        }

                        $stock = Stock::where('branch_id', $branchId)
                            ->where('product_id', $productId)
                            ->when($variantId, fn ($q) => $q->where('product_variant_id', $variantId))
                            ->value('stock') ?? 0;

                        $product = Product::find($productId);
                        $unit = $product?->unit->name ?? 'Pcs';

                        return new HtmlString('<strong>'.__('Current Balance').":</strong> {$stock} {$unit}");
                    }),

                Radio::make('direction')
                    ->label('Adjustment Type')
                    ->options([
                        'in' => __('Increase / Stock In (+)'),
                        'out' => __('Decrease / Stock Out (-)'),
                    ])
                    ->default('in')
                    ->inline()
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('reason', $state === 'in' ? 'Pembelian Kas Eceran' : 'Barang Rusak / Pecah')
                    ),

                TextInput::make('quantity')
                    ->label('Quantity')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->required()
                    ->live(),

                Select::make('reason')
                    ->label('Adjustment Reason')
                    ->options(fn (callable $get) => $get('direction') === 'out' ? [
                        'Barang Rusak / Pecah' => __('Damaged / Broken Goods'),
                        'Barang Hilang / Selisih' => __('Lost / Discrepancy'),
                        'Kadaluarsa / Tidak Layak Jual' => __('Expired / Unsellable'),
                        'Pemakaian Internal Bengkel' => __('Internal Workshop Usage'),
                        'Koreksi Fisik Kurang' => __('Physical Count Shortage'),
                        'Lainnya' => __('Other'),
                    ] : [
                        'Pembelian Kas Eceran' => __('Retail Cash Purchase'),
                        'Koreksi Fisik Lebih' => __('Physical Count Surplus'),
                        'Barang Ditemukan Kembali' => __('Recovered Goods'),
                        'Retur Pelanggan Manual' => __('Manual Customer Return'),
                        'Lainnya' => __('Other'),
                    ])
                    ->required(),

                Textarea::make('note')
                    ->label('Additional Notes (Optional)')
                    ->placeholder(__('Adjustment details...'))
                    ->rows(2),

                // Serial Out
                Select::make('selected_serials')
                    ->label('Select Serial Numbers to Deduct')
                    ->multiple()
                    ->visible(function (callable $get) {
                        $productId = $get('product_id');
                        $product = Product::find($productId);

                        return $product?->has_sn && $get('direction') === 'out';
                    })
                    ->options(function (callable $get) {
                        $branchId = $get('branch_id');
                        $variantId = $get('product_variant_id');
                        if (! $branchId || ! $variantId) {
                            return [];
                        }

                        return ProductSerial::where('branch_id', $branchId)
                            ->where('product_variant_id', $variantId)
                            ->where('status', 'available')
                            ->pluck('serial_number', 'id')
                            ->toArray();
                    })
                    ->required(function (callable $get) {
                        $productId = $get('product_id');
                        $product = Product::find($productId);

                        return $product?->has_sn && $get('direction') === 'out';
                    }),

                // Serial In
                TagsInput::make('new_serials')
                    ->label('Register New Serial Numbers')
                    ->visible(function (callable $get) {
                        $productId = $get('product_id');
                        $product = Product::find($productId);

                        return $product?->has_sn && $get('direction') === 'in';
                    })
                    ->placeholder(__('Type serial number and press Enter'))
                    ->required(function (callable $get) {
                        $productId = $get('product_id');
                        $product = Product::find($productId);

                        return $product?->has_sn && $get('direction') === 'in';
                    }),
            ])
            ->action(function (array $data) {
                try {
                    $service = app(StockAdjustmentService::class);
                    $newStock = $service->adjust(
                        branchId: (int) $data['branch_id'],
                        productId: (int) $data['product_id'],
                        variantId: ! empty($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
                        direction: $data['direction'],
                        quantity: (int) $data['quantity'],
                        reason: $data['reason'],
                        note: $data['note'] ?? null,
                        selectedSerialIds: $data['selected_serials'] ?? [],
                        newSerialNumbers: $data['new_serials'] ?? []
                    );

                    $sign = $data['direction'] === 'in' ? '+' : '-';
                    $product = Product::find($data['product_id']);
                    $unit = $product?->unit->name ?? 'Pcs';

                    Notification::make()
                        ->title(__('Stock Adjusted Successfully'))
                        ->body(__('Change: :sign:quantity :unit. Current stock balance: :stock :unit.', [
                            'sign' => $sign,
                            'quantity' => $data['quantity'],
                            'unit' => $unit,
                            'stock' => $newStock->stock,
                        ]))
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    static::notifyAdjustmentFailure($e, (int) $data['branch_id']);

                    throw new Halt;
                }
            });
    }

    /**
     * Tampilkan notifikasi kegagalan penyesuaian stok beserta tombol pintasan kontekstual
     * ke Sales History (Refund) atau Stock Transfer apabila role & cabang user memiliki akses.
     */
    protected static function notifyAdjustmentFailure(\Throwable $e, int $branchId): void
    {
        $notification = Notification::make()
            ->title(__('Stock Adjustment Failed'))
            ->body($e->getMessage())
            ->danger();

        $user = Filament::auth()->user();
        $activeBranchId = session('current_branch_id');
        $isSameBranch = ! $activeBranchId || (int) $activeBranchId === $branchId;

        if (
            $e->getCode() === StockAdjustmentService::ERR_SERIAL_SOLD
            && $isSameBranch
            && SaleResource::canViewAny()
            && $user?->can('viewAny', Sale::class)
        ) {
            $notification->actions([
                Action::make('open_sales_history')
                    ->label(__('Open Sales History (Void)'))
                    ->url(SaleResource::getUrl('index'))
                    ->button(),
            ]);
        } elseif (
            $e->getCode() === StockAdjustmentService::ERR_SERIAL_OTHER_BRANCH
            && StockTransferResource::canViewAny()
            && $user?->can('viewAny', StockTransfer::class)
        ) {
            $notification->actions([
                Action::make('open_stock_transfer')
                    ->label(__('Open Stock Transfer'))
                    ->url(StockTransferResource::getUrl('index'))
                    ->button(),
            ]);
        }

        $notification->send();
    }
}
