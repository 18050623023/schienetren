<?php

namespace App\Filament\Tenant\Resources\Repairs\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

// Tidak Di Pakai
class RepairInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Repair Information'))
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('code')->label('Repair Code'),
                            TextEntry::make('client.name')->label('Client'),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge(),
                        ]),
                    ]),

                Section::make(__('Device Status'))
                    ->schema([
                        RepeatableEntry::make('repairDevices')
                            ->label('')
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('deviceType.name')->label('Type'),
                                    TextEntry::make('brand.name')->label('Brand'),
                                    TextEntry::make('model')->label('Model'),
                                    TextEntry::make('status')
                                        ->label('Work Status')
                                        ->badge(),
                                    TextEntry::make('problems')->label('Problems')->columnSpan(2),
                                    TextEntry::make('diagnosis')->label('Diagnosis'),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
