<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Actions;

use App\Enums\TenantFeature;
use App\Models\Tenant\PurchaseOrder;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

class PurchaseOrderActionStatus
{
    public static function confirmAction(PurchaseOrder $purchase): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER), 403, __('Purchase Order feature is not active on your subscription plan.'));

        $purchase->status = 'confirmed';
        $purchase->confirmed_at = now();
        $purchase->confirmed_by = Filament::auth()->user()->id;
        $purchase->save();

        Notification::make()
            ->title(fn () => __('Purchase Order status changed to CONFIRMED'))
            ->success()
            ->send();
    }

    public static function cancelAction(PurchaseOrder $purchase): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER), 403, __('Purchase Order feature is not active on your subscription plan.'));
        $purchase->status = 'canceled';
        $purchase->canceled_at = now();
        $purchase->canceled_by = Filament::auth()->user()->id;
        $purchase->save();

        Notification::make()
            ->title(fn () => __('Purchase Order status changed to CANCELED'))
            ->success()
            ->send();
    }
}
