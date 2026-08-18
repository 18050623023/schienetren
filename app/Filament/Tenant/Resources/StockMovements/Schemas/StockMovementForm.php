<?php

namespace App\Filament\Tenant\Resources\StockMovements\Schemas;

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
                Section::make('Informasi Mutasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('branch.name')->label('Lokasi Cabang'),
                        TextEntry::make('created_at')->label('Tanggal & Waktu')->dateTime(),
                        
                        TextEntry::make('direction')
                            ->label('Jenis Pergerakan')
                            ->badge()
                            ->color(fn (string $state) => match($state) {
                                'in' => 'success',
                                'out' => 'danger',
                                'adjust' => 'warning',
                            }),
                            
                        TextEntry::make('quantity')
                            ->label('Kuantitas')
                            ->numeric(),
                    ]),

                Section::make('Detail Item & Dokumen')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('product.name')
                            ->label('Produk')
                            ->formatStateUsing(function ($record) {
                                $name = $record->product->name;
                                if ($record->product_variant_id) {
                                    $name .= ' (' . $record->productVariant->name . ')';
                                }
                                return $name;
                            }),
                            
                        TextEntry::make('source_type')
                            ->label('Dokumen Referensi')
                            ->formatStateUsing(function ($record) {
                                // dd($record);
                                // Menerjemahkan Polymorphic Class menjadi nama yang ramah pengguna
                                $type = class_basename($record->source_type);
                                return $type . ' (ID: ' . $record->source_id . ')';
                            }),

                        TextEntry::make('note')
                            ->label('Catatan Mutasi')
                            ->columnSpanFull(),
                    ]),



            ]);
    }
}
