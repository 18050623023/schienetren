<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Forms;

use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use Closure;
use Filament\Actions\Action;
use Filament\Forms;

class ProductVariantForm
{
    public static function schema(Product $product): array
    {
        return [
            Forms\Components\Select::make('product_variant_id')
                ->label('Product Variant')
                ->options(fn ($record) =>
                    // dd($record),
                    $record
                        ? ProductVariant::where('product_id', $record->id)->pluck('sku', 'id')
                        : []
                )
                ->disabled(fn ($record) =>
                    // dd($record)
                    $record?->has_variant == 1
                )
                ->extraAttributes(fn ($record) =>
                    // dd($record, $get('product_id')),
                    $record?->has_variant == 0
                        ? ['style' => 'display: none;']
                        : []
                )

                ->afterStateHydrated(function ($state, callable $set, $record, $get) {
                    $product = Product::find($get('product_id'));

                    if ($product && $product->has_variant == 0 && $record?->product_variant_id) {
                        $set('product_variant_id', $record->product_variant_id);
                    }
                })
                ->dehydrated()
                ->searchable()
                ->required()
                ->columnSpan(2),

            // Aturan bisnis: untuk produk ber-SN, actual_qty bersifat read-only dan selalu dihitung otomatis
            // dari daftar serial (OK + EXTRA) agar mengetik angka manual tidak memotong daftar serial secara acak.
            Forms\Components\TextInput::make('actual_qty')
                ->label('Actual Qty')
                ->numeric()
                ->minValue(0)
                ->required()
                ->readOnly(fn () => (bool) $product->has_sn)
                ->helperText(fn () => $product->has_sn
                    ? __('Calculated automatically from serial numbers with status OK or EXTRA.')
                    : null
                )
                ->live()
                ->afterStateUpdated(function (callable $set, callable $get, $state) use ($product) {
                    if ($product->has_sn) {
                        return;
                    }

                    $set(
                        'difference',
                        (int) ($state ?? 0) - (int) ($get('system_qty') ?? 0)
                    );
                }),

            Forms\Components\TextInput::make('system_qty')
                ->label('System Qty')
                ->disabled()
                ->dehydrated(),

            Forms\Components\TextInput::make('difference')
                ->label('Difference')
                // ->columnSpanFull()
                ->disabled()
                ->dehydrated(false)
                ->live(),

            Forms\Components\Textarea::make('note')
                ->label('Notes')
                ->columnSpan(1)
                ->rows(2),

            // Repeater untuk serial
            Forms\Components\Repeater::make('serials')
                ->label('Serial Numbers')
                // ->deletable(false)
                ->columnSpanFull()
                ->columns(3)
                ->live(debounce: 300)

                ->deleteAction(function (Action $action) {
                    $action->visible(function (array $arguments, Forms\Components\Repeater $component) {
                        $items = $component->getState();

                        $item = $items[$arguments['item']] ?? null;

                        // dd($item);
                        // ✅ tampilkan tombol hapus hanya jika item belum punya id (item baru)
                        return ! isset($item['product_serial_id']);
                    });
                })
                ->afterStateUpdated(function (callable $set, callable $get) {

                    $serials = $get('serials') ?? [];

                    $actualQty = collect($serials)
                        ->where('status', '!=', 'LOST')
                        ->count();

                    $set('actual_qty', $actualQty);

                    $set(
                        'difference',
                        $actualQty - ($get('system_qty') ?? 0)
                    );
                })
                ->schema([
                    // Nomor serial bawaan sistem (punya product_serial_id) dikunci read-only agar auditor
                    // tidak tidak sengaja menimpa SN lama; cegah juga duplikasi SN dalam satu item audit.
                    Forms\Components\TextInput::make('serial_number')
                        ->label('Serial')
                        ->required()
                        ->maxLength(255)
                        ->readOnly(fn ($get) => filled($get('product_serial_id')))
                        ->rule(function ($get) {
                            return function (string $attribute, $value, Closure $fail) use ($get) {
                                $normalized = trim((string) $value);
                                if ($normalized === '') {
                                    return;
                                }

                                $count = collect($get('../../serials') ?? [])
                                    ->pluck('serial_number')
                                    ->map(fn ($sn) => trim((string) $sn))
                                    ->filter()
                                    ->filter(fn ($sn) => $sn === $normalized)
                                    ->count();

                                if ($count > 1) {
                                    $fail(__('This serial number is already entered in another row.'));

                                    return;
                                }

                                // Validasi dini: tolak SN EXTRA yang saat ini masih 'available' di cabang lain
                                // agar staf langsung diarahkan memakai fitur Stock Transfer.
                                $branchId = session('current_branch_id');
                                $variantId = $get('../../product_variant_id');
                                if ($branchId && $variantId && blank($get('product_serial_id'))) {
                                    $otherBranchSerial = ProductSerial::with('branch')
                                        ->where('product_variant_id', $variantId)
                                        ->where('serial_number', $normalized)
                                        ->where('branch_id', '!=', $branchId)
                                        ->where('status', 'available')
                                        ->first();

                                    if ($otherBranchSerial) {
                                        $fail(__("Serial number ':sn' is currently available in branch ':branch'. Please use Stock Transfer instead.", [
                                            'sn' => $normalized,
                                            'branch' => $otherBranchSerial->branch?->name ?? '#'.$otherBranchSerial->branch_id,
                                        ]));
                                    }
                                }
                            };
                        })
                        ->columnSpan(1),
                    // Serial baru yang ditambahkan manual oleh auditor otomatis berstatus EXTRA.
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'OK' => __('OK'),
                            'LOST' => __('Lost'),
                            'EXTRA' => __('Extra'),
                        ])
                        ->default('EXTRA')
                        ->required(),
                    Forms\Components\Textarea::make('note')
                        ->label('Notes')
                        ->rows(2),
                ])
                ->minItems(0)
                ->visible(fn () => (bool) $product->has_sn),
        ];
    }
}
