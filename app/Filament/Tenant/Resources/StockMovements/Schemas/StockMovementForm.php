<?php

namespace App\Filament\Tenant\Resources\StockMovements\Schemas;

use App\Filament\Tenant\Resources\GoodsReceipts\GoodsReceiptsResource;
use App\Filament\Tenant\Resources\Products\ProductResource;
use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\RepairWarrantyClaimResource;
use App\Filament\Tenant\Resources\Sales\SaleResource;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\StockTransfers\StockTransferResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(__('Movement Information'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('branch.name')->label('Branch Location'),
                        TextEntry::make('created_at')->label('Date & Time')->dateTime(),

                        TextEntry::make('direction')
                            ->label('Movement Type')
                            ->badge()
                            ->formatStateUsing(fn (string $state) => match ($state) {
                                'in' => __('In'),
                                'out' => __('Out'),
                                'adjust' => __('Adjust'),
                                default => strtoupper($state),
                            })
                            ->color(fn (string $state) => match ($state) {
                                'in' => 'success',
                                'out' => 'danger',
                                'adjust' => 'warning',
                            }),

                        TextEntry::make('quantity')
                            ->label('Quantity')
                            ->numeric(),
                    ]),

                Section::make(__('Item & Document Details'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('product.name')
                            ->label('Product')
                            ->formatStateUsing(function ($record) {
                                $name = $record->product->name;
                                if ($record->product_variant_id) {
                                    $name .= ' ('.$record->productVariant->name.')';
                                }

                                return $name;
                            }),

                        TextEntry::make('source_type')
                            ->label('Reference Document')
                            ->badge()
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
                                    default => 'secondary',
                                };
                            })
                            ->formatStateUsing(function ($record) {
                                $base = class_basename($record->source_type);
                                $label = match ($base) {
                                    'SaleItem' => __('POS Sale'),
                                    'RepairItem' => __('Repair / Service'),
                                    'StockOpname' => __('Stock Opname'),
                                    'purchase' => __('Goods Receipt (PO)'),
                                    'stock_transfer_ship' => __('Outbound Transfer'),
                                    'stock_transfer_receive' => __('Inbound Transfer'),
                                    'RepairWarrantyClaim' => __('Warranty Claim'),
                                    'Product' => __('Opening Balance'),
                                    'manual_adjustment' => __('Manual Adjustment'),
                                    default => $base,
                                };

                                return $label.($record->source_id ? ' ('.__('Ref ID: #:id', ['id' => $record->source_id]).')' : '');
                            })
                            ->url(fn ($record) => self::resolveSourceUrl($record), shouldOpenInNewTab: true)
                            ->suffixAction(
                                Action::make('view_source')
                                    ->label(__('Open Document'))
                                    ->icon('heroicon-m-arrow-top-right-on-square')
                                    ->color('primary')
                                    ->tooltip(__('Open Reference Document'))
                                    ->visible(fn ($record) => (bool) self::resolveSourceUrl($record))
                                    ->url(fn ($record) => self::resolveSourceUrl($record), shouldOpenInNewTab: true)
                            ),

                        TextEntry::make('note')
                            ->label('Movement Notes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function resolveSourceUrl($record): ?string
    {
        if (! $record || ! $record->source_type) {
            return null;
        }

        $base = class_basename($record->source_type);

        try {
            switch ($base) {
                case 'SaleItem':
                    $invoice = null;
                    try {
                        $invoice = $record->source?->sale?->invoice_number;
                    } catch (\Throwable) {
                    }

                    if (! $invoice && preg_match('/#([A-Za-z0-9\-]+)/', $record->note ?? '', $matches)) {
                        $invoice = $matches[1];
                    }
                    $url = SaleResource::getUrl('index', panel: 'tenant');

                    return $invoice ? $url.'?tableSearch='.urlencode($invoice) : $url;

                case 'RepairItem':
                    $code = null;
                    try {
                        $code = $record->source?->repairDevice?->repair?->code;
                    } catch (\Throwable) {
                    }

                    if (! $code && preg_match('/(?:reparasi|servis)\s+([A-Za-z0-9\-]+)/i', $record->note ?? '', $matches)) {
                        $code = $matches[1];
                    }
                    $url = RepairResource::getUrl('index', panel: 'tenant');

                    return $code ? $url.'?tableSearch='.urlencode($code) : $url;

                case 'StockOpname':
                    if ($record->source_id) {
                        return StockOpnameResource::getUrl('view', ['record' => $record->source_id], panel: 'tenant');
                    }

                    return StockOpnameResource::getUrl('index', panel: 'tenant');

                case 'stock_transfer_ship':
                case 'stock_transfer_receive':
                    if ($record->source_id) {
                        return StockTransferResource::getUrl('edit', ['record' => $record->source_id], panel: 'tenant');
                    }

                    return StockTransferResource::getUrl('index', panel: 'tenant');

                case 'purchase':
                    if ($record->source_id) {
                        return GoodsReceiptsResource::getUrl('view', ['record' => $record->source_id], panel: 'tenant');
                    }

                    return GoodsReceiptsResource::getUrl('index', panel: 'tenant');

                case 'RepairWarrantyClaim':
                    if ($record->source_id) {
                        return RepairWarrantyClaimResource::getUrl('edit', ['record' => $record->source_id], panel: 'tenant');
                    }

                    return RepairWarrantyClaimResource::getUrl('index', panel: 'tenant');

                case 'Product':
                    if ($record->source_id) {
                        return ProductResource::getUrl('edit', ['record' => $record->source_id], panel: 'tenant');
                    }

                    return ProductResource::getUrl('index', panel: 'tenant');

                default:
                    return null;
            }
        } catch (\Throwable $e) {
            return null;
        }
    }
}
