<?php

namespace App\Filament\Tenant\Resources\Products\Tables;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class ProductStockDetail
{
    public static function make(): array
    {
        return [
            Section::make('Product Information')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('code')->label('Code'),
                        TextEntry::make('name')->label('Name'),
                        TextEntry::make('has_sn')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
                    ]),
                ]),

            Section::make('Stock per Variant & Branch')
                ->schema([
                    RepeatableEntry::make('variants')
                        ->label('')
                        ->columns(6)
                        ->schema([

                            TextEntry::make('name')
                                ->label('Variant')
                                ->columnSpan(1)
                                ->weight('bold'),

                            RepeatableEntry::make('stocks')
                                ->label('')
                                ->columnSpan(5)
                                ->schema([
                                    Grid::make(3)->schema([

                                        TextEntry::make('branch.name')
                                            ->label('Cabang'),

                                        TextEntry::make('stock')
                                            ->label('Stock')
                                            ->state(fn ($record) => $record->stock.' '.$record->product->unit->name),

                                        TextEntry::make('updated_at')
                                            ->label('Update')
                                            ->since(),

                                        RepeatableEntry::make('serials')
                                            ->label('Serial Numbers')
                                            ->visible(fn ($record) => $record->product->has_sn)
                                            ->columnSpan(3)
                                            ->state(function ($record) {
                                                return $record->productVariant->productSerial->map(fn ($item) => [
                                                    'serial_number' => $item->serial_number,
                                                    'status' => $item->status,
                                                    'updated_at' => $item->updated_at,
                                                ])->toArray();
                                            })
                                            ->schema([
                                                Grid::make(3)->schema([
                                                    TextEntry::make('serial_number')
                                                        ->label('Serial'),

                                                    TextEntry::make('status')
                                                        ->badge(),

                                                    TextEntry::make('updated_at')
                                                        ->since(),

                                                ])
                                            ])
                                    ]),
                                ]),
                        ]),
                ]),
        ];
    }
}
?>
