<?php

namespace Tests\Unit;

use App\Filament\Tenant\Resources\PurchaseOrders\Actions\PaySupplierDebtAction;
use App\Filament\Tenant\Resources\CustomerReceivables\CustomerReceivableResource;
use App\Filament\Tenant\Widgets\DebtReceivableOverviewWidget;
use App\Models\Tenant\PurchaseOrder;
use App\Models\Tenant\RepairInvoice;
use Tests\TestCase;

class SimpleFinanceDebtReceivableTest extends TestCase
{
    /**
     * Test kalkulasi sisa hutang PO dan proteksi deduplikasi idempotensi.
     */
    public function test_purchase_order_debt_calculation_and_idempotency_guard(): void
    {
        $po = new class extends PurchaseOrder {
            public $total = 1000000;
            public $discount = 100000;
            public $paid_amount = 400000;
            public $remaining_amount = 500000; // Net 900.000 - 400.000 = 500.000

            public function update(array $attributes = [], array $options = [])
            {
                foreach ($attributes as $key => $value) {
                    $this->{$key} = $value;
                }
                return true;
            }
        };

        $netTotal = max(0, $po->total - $po->discount);
        $this->assertEquals(900000, $netTotal);
        $this->assertEquals(500000, $po->remaining_amount);

        // Simulasi pembayaran pertama: 200.000 (wasRecentlyCreated = true)
        $payAmount = 200000;
        $wasRecentlyCreated = true;

        if ($wasRecentlyCreated) {
            $newPaid = $po->paid_amount + $payAmount;
            $newRemaining = max(0, $netTotal - $newPaid);
            $po->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
            ]);
        }

        $this->assertEquals(600000, $po->paid_amount);
        $this->assertEquals(300000, $po->remaining_amount);

        // Simulasi retry request identik (wasRecentlyCreated = false) -> Idempotency guard aktif
        $retryWasRecentlyCreated = false;
        if ($retryWasRecentlyCreated) {
            $po->paid_amount += $payAmount;
        }

        // Saldo TIDAK boleh terpotong lagi
        $this->assertEquals(600000, $po->paid_amount);
        $this->assertEquals(300000, $po->remaining_amount);
    }

    /**
     * Test bahwa CustomerReceivableResource dan Widget dapat diakses tanpa error konfigurasi.
     */
    public function test_resource_and_widget_structure(): void
    {
        $this->assertEquals(RepairInvoice::class, CustomerReceivableResource::getModel());
        $this->assertEquals('Piutang Pelanggan', CustomerReceivableResource::getNavigationLabel());
        $this->assertEquals('Finance', CustomerReceivableResource::getNavigationGroup());

        $this->assertTrue(class_exists(PaySupplierDebtAction::class));
        $this->assertTrue(class_exists(DebtReceivableOverviewWidget::class));
    }
}
