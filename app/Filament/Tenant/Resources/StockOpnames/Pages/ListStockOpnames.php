<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages;

use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStockOpnames extends ListRecords
{
    protected static string $resource = StockOpnameResource::class;

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         CreateAction::make()
    //             ->createAnother(false)
    //             ->visible(fn () => request()->get('type') !== 'regular')
    //             ->label('New Initial Stock')
    //             ->extraAttributes([
    //                 'onclick' => "return confirm('Initial stock hanya boleh dilakukan sekali setiap cabangnya dan hanya jika stok masih 0 dicabang tersebut. dan Demi Berjalannya kalkulasi stock dengan benar, Data yang disimpan TIDAK BISA DIUBAH kembali. Pastikan semua isian sudah benar. Dan jika ingin tambahan Stock, lanjutke menu purchase');",
    //             ]),
    //     ];
    // }



    public function getTabs(): array
    {
        return [
            'audit' => Tab::make('Audit Stock Opname')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', '=', 'regular')),
            'initial' => Tab::make('Initial Stock ')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', '=', 'initial')),
        ];
    }


    // protected function getTableQuery(): Builder
    // {
    //     $type = request()->query('type'); // initial / regular

    //     return parent::getTableQuery()
    //         ->when($type, function (Builder $query) use ($type) {
    //             $query->where('type', $type);
    //         });
    // }
}
