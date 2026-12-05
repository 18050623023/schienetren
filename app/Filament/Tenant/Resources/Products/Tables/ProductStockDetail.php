<?php

namespace App\Filament\Tenant\Resources\Products\Tables;

// use Filament\Tables\Actions\RestoreBulkAction;
// use Filament\Tables\Actions\ForceDeleteBulkAction;
// use Filament\Tables\Actions\RestoreAction;
// use Filament\Tables\Actions\ForceDeleteAction;

use App\Models\Tenant\ProductSerial;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class ProductStockDetail
{
    public static function make(): array
    {
        return [
            Section::make(__('Product Information'))
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('code')->label('Code'),
                        TextEntry::make('name')->label('Name'),
                        TextEntry::make('has_sn')
                            ->label('Has Serial Number')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state ? __('Yes') : __('No')),
                    ]),
                ]),

            Section::make(__('Stock per Variant & Branch'))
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
                                            ->label('Branch'),

                                        TextEntry::make('stock')
                                            ->label('Stock')
                                            ->state(fn ($record) => $record->stock.' '.$record->product->unit->name),

                                        TextEntry::make('updated_at')
                                            ->label('Updated')
                                            ->since(),

                                        TextEntry::make('serial_summary')
                                            ->label('Serial Numbers')
                                            ->visible(fn ($record) => $record->product->has_sn)
                                            ->columnSpan(3)
                                            ->state(function ($record) {
                                                $count = ProductSerial::query()->where('product_variant_id', $record->product_variant_id)
                                                    ->where('branch_id', $record->branch_id)
                                                    ->count('id');

                                                return __(':count Item(s)', ['count' => $count]);
                                            })
                                            ->suffixAction(
                                                Action::make('view_all_serials')
                                                    ->label(__('View Details'))
                                                    ->icon('heroicon-m-eye')
                                                    ->modalHeading(__('Serial Number List'))
                                                    ->modalSubmitAction(false)
                                                    ->modalCancelActionLabel(__('Close'))
                                                    ->modalContent(fn ($record) => view('filament.tenant.components.serial-modal', ['stockId' => $record->id]))
                                            ),
                                    ]),
                                ]),
                        ]),
                ]),
        ];
    }
}
