<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Pages;

use App\Filament\Tenant\Resources\PurchaseOrders\Actions\PaySupplierDebtAction;
use App\Filament\Tenant\Resources\PurchaseOrders\Actions\PurchaseOrderActionStatus;
use App\Filament\Tenant\Resources\PurchaseOrders\Actions\UploadSupplierInvoiceAction;
use App\Filament\Tenant\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\Tenant\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Vinkla\Hashids\Facades\Hashids;

class ViewPurchaseOrder extends ViewRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PaySupplierDebtAction::configure(
                Action::make('pay_debt')
            ),

            UploadSupplierInvoiceAction::configure(
                Action::make('upload_invoice')
            ),

            Action::make('receive')
                ->label(__('Goods Receipt'))
                ->icon('heroicon-o-truck')
                ->color('warning')
                ->visible(fn ($record) => in_array($record->status, ['confirmed', 'partially']))
                ->url(fn ($record) => route('filament.tenant.resources.goods-receipts.create', [
                    'poid' => Hashids::encode($record->id),
                ])),

            Action::make('Confirm')
                ->label(__('Confirm'))
                ->icon('heroicon-s-arrow-up-on-square-stack')
                ->color('success')
                ->visible(fn ($record) => in_array($record->status, ['draft']))
                ->requiresConfirmation()
                ->modalHeading(__('Confirm Purchase Order'))
                ->modalDescription(__('Are you sure you want to confirm this Purchase Order? Data cannot be modified after confirmation.'))
                ->action(fn (PurchaseOrder $record) => PurchaseOrderActionStatus::confirmAction($record)
                ),

            EditAction::make()
                ->visible(fn ($record) => in_array($record->status, ['draft'])),
            RestoreAction::make(),
            ForceDeleteAction::make(),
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
