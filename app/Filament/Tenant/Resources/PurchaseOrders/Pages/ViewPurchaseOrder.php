<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Pages;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;

use App\Filament\Tenant\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPurchaseOrder extends ViewRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RestoreAction::make(),
            ForceDeleteAction::make(),
            EditAction::make()
                    ->visible(fn ($record) => in_array($record->status, ['draft']) ),
        ];
    }

    // public function getRecord(): Model
    // {
    //     $record = parent::getRecord();

    //     dd($record);

    //     return $record;
    // }



    // public static function getRelationship(): string
    // {
    //     return 'goodsReceipts';
    // }


}
