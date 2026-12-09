<?php

namespace App\Services\Reports;

use App\Models\Tenant\FinanceExpense;
use App\Models\Tenant\PurchaseOrder;
use App\Models\Tenant\RepairInvoice;
use App\Models\Tenant\RepairPayment;
use App\Models\Tenant\Sale;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReportService
{
    /**
     * 1. Laporan Arus Kas Masuk & Keluar (Cash Flow)
     */
    public function getCashFlowReport(array $filters): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $paymentMethodId = $filters['payment_method_id'] ?? null;

        // 1. Kas Masuk: Pembayaran invoice servis (non-refund)
        $cashInQuery = RepairPayment::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->forPaymentMethod($paymentMethodId)
            ->where(function ($q) {
                $q->whereNull('type')->orWhere('type', '!=', 'refund');
            })
            ->with([
                'repairInvoice.repair.client',
                'repairInvoice.repair.branch',
                'paymentMethod',
            ]);

        $cashInPayments = $cashInQuery->get();

        // 1.b Kas Masuk: Penjualan Langsung POS Retail
        $posSaleQuery = Sale::query()
            ->completed()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->forPaymentMethod($paymentMethodId)
            ->with([
                'client',
                'branch',
                'paymentMethod',
            ]);

        $posSales = $posSaleQuery->get();

        // 2. Kas Keluar: Beban operasional toko (FinanceExpense)
        $expenseQuery = FinanceExpense::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->forPaymentMethod($paymentMethodId)
            ->with([
                'account',
                'paymentMethod',
                'branch',
                'creator',
            ]);

        $expenses = $expenseQuery->get();

        // 3. Kas Keluar: Pengembalian dana klaim garansi (Refunds)
        $refundQuery = RepairPayment::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->forPaymentMethod($paymentMethodId)
            ->where('type', 'refund')
            ->with([
                'repairInvoice.repair.client',
                'repairInvoice.repair.branch',
                'paymentMethod',
            ]);

        $refunds = $refundQuery->get();

        $totalCashIn = (float) $cashInPayments->sum('amount') + (float) $posSales->sum('grand_total');
        $totalExpenses = (float) $expenses->sum('amount');
        $totalRefunds = (float) $refunds->sum('amount');
        $totalCashOut = $totalExpenses + $totalRefunds;
        $netCashFlow = $totalCashIn - $totalCashOut;

        // Gabungkan transaksi menjadi timeline kronologis
        $transactions = [];

        foreach ($cashInPayments as $p) {
            $date = $p->payment_date ?: $p->created_at;
            $clientName = $p->repairInvoice?->repair?->client?->name ?? __('Customer');
            $repairCode = $p->repairInvoice?->repair?->code ?? '-';

            $transactions[] = [
                'type' => 'in',
                'type_label' => __('Cash In (Service)'),
                'date' => Carbon::parse($date)->format('d/m/Y H:i'),
                'raw_date' => Carbon::parse($date),
                'reference' => $p->reference_number ?: "PAY-{$p->id}",
                'description' => __('Service Payment :code - :client', ['code' => $repairCode, 'client' => $clientName]),
                'branch' => $p->repairInvoice?->repair?->branch?->name ?? '-',
                'method' => $p->paymentMethod?->name ?? __('Cash'),
                'amount' => (float) $p->amount,
            ];
        }

        $defaultClientName = trim((string) settingTenant('default_client_name', __('Walk-in Customer'))) ?: __('Walk-in Customer');

        foreach ($posSales as $s) {
            $date = $s->date ?: $s->created_at;
            $clientName = $s->client?->name ?? $defaultClientName;

            $transactions[] = [
                'type' => 'in',
                'type_label' => __('Cash In (POS)'),
                'date' => Carbon::parse($date)->format('d/m/Y H:i'),
                'raw_date' => Carbon::parse($date),
                'reference' => $s->invoice_number,
                'description' => __('POS Direct Sale - :client', ['client' => $clientName]),
                'branch' => $s->branch?->name ?? '-',
                'method' => $s->paymentMethod?->name ?? __('Cash'),
                'amount' => (float) $s->grand_total,
            ];
        }

        foreach ($expenses as $e) {
            $catName = $e->account?->name ?? __('Operational');

            $transactions[] = [
                'type' => 'out',
                'type_label' => __('Cash Out'),
                'date' => Carbon::parse($e->date)->format('d/m/Y'),
                'raw_date' => Carbon::parse($e->date),
                'reference' => $e->reference_number ?: "EXP-{$e->id}",
                'description' => "[{$catName}] ".($e->description ?: __('Store Operating Expense')),
                'branch' => $e->branch?->name ?? '-',
                'method' => $e->paymentMethod?->name ?? __('Store Cash'),
                'amount' => (float) $e->amount,
            ];
        }

        foreach ($refunds as $rf) {
            $date = $rf->payment_date ?: $rf->created_at;
            $clientName = $rf->repairInvoice?->repair?->client?->name ?? __('Customer');
            $repairCode = $rf->repairInvoice?->repair?->code ?? '-';

            $transactions[] = [
                'type' => 'out',
                'type_label' => __('Customer Refund'),
                'date' => Carbon::parse($date)->format('d/m/Y H:i'),
                'raw_date' => Carbon::parse($date),
                'reference' => $rf->reference_number ?: "REF-{$rf->id}",
                'description' => __('Service Refund :code - :client (:reason)', [
                    'code' => $repairCode,
                    'client' => $clientName,
                    'reason' => (string) $rf->refund_reason,
                ]),
                'branch' => $rf->repairInvoice?->repair?->branch?->name ?? '-',
                'method' => $rf->paymentMethod?->name ?? __('Cash'),
                'amount' => (float) $rf->amount,
            ];
        }

        // Urutkan transaksi dari yang terbaru
        usort($transactions, fn($a, $b) => $b['raw_date'] <=> $a['raw_date']);

        // Rincian berdasarkan metode pembayaran
        $methodBreakdown = [];
        foreach ($transactions as $t) {
            $m = $t['method'];
            if (!isset($methodBreakdown[$m])) {
                $methodBreakdown[$m] = ['in' => 0, 'out' => 0, 'net' => 0];
            }
            if ($t['type'] === 'in') {
                $methodBreakdown[$m]['in'] += $t['amount'];
            } else {
                $methodBreakdown[$m]['out'] += $t['amount'];
            }
            $methodBreakdown[$m]['net'] = $methodBreakdown[$m]['in'] - $methodBreakdown[$m]['out'];
        }

        return [
            'summary' => [
                'total_cash_in' => $totalCashIn,
                'total_cash_out' => $totalCashOut,
                'total_expenses' => $totalExpenses,
                'total_refunds' => $totalRefunds,
                'net_cash_flow' => $netCashFlow,
                'total_transactions' => count($transactions),
            ],
            'methods' => $methodBreakdown,
            'rows' => $transactions,
        ];
    }

    /**
     * 2. Laporan Laba Rugi Operasional Sederhana (Simple P&L)
     */
    public function getProfitLossReport(array $filters): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        // 1. Pendapatan Operasional dari Invoice Servis
        $invoiceQuery = RepairInvoice::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->where('status', '!=', 'refunded')
            ->with([
                'repair.repairDevices.repairItems.productVariant',
                'discount',
                'tax',
            ]);

        $invoices = $invoiceQuery->get();

        $grossRevenue = 0.0;
        $totalDiscount = 0.0;
        $totalRevenue = 0.0; // Pendapatan Bersih (Net Revenue, TIDAK termasuk pajak)
        $totalPaidRevenue = 0.0;
        $totalTaxCollected = 0.0;
        $totalCogs = 0.0; // HPP Modal Barang / Suku Cadang Terjual

        $discountGroups = [];
        $taxGroups = [];

        $recordDiscount = function (string $key, string $name, ?string $code, float $amount) use (&$discountGroups): void {
            if ($amount <= 0) {
                return;
            }
            if (! isset($discountGroups[$key])) {
                $discountGroups[$key] = [
                    'name' => $name,
                    'code' => $code ?: '-',
                    'tx_count' => 0,
                    'amount' => 0.0,
                ];
            }
            $discountGroups[$key]['tx_count']++;
            $discountGroups[$key]['amount'] += $amount;
        };

        $recordTax = function (string $key, string $name, string $rateLabel, float $amount) use (&$taxGroups): void {
            if ($amount <= 0) {
                return;
            }
            if (! isset($taxGroups[$key])) {
                $taxGroups[$key] = [
                    'name' => $name,
                    'rate_label' => $rateLabel,
                    'tx_count' => 0,
                    'amount' => 0.0,
                ];
            }
            $taxGroups[$key]['tx_count']++;
            $taxGroups[$key]['amount'] += $amount;
        };

        foreach ($invoices as $inv) {
            $invTax = max(0.0, (float) ($inv->tax_amount ?? 0));
            $invGrand = max(0.0, (float) ($inv->grand_total ?? 0));
            $invNet = max(0.0, $invGrand - $invTax);
            $invSub = (float) ($inv->subtotal ?? 0);
            $invDiscount = $invSub > $invNet ? round($invSub - $invNet, 2) : 0.0;
            $invGross = $invNet + $invDiscount;

            $grossRevenue += $invGross;
            $totalDiscount += $invDiscount;
            $totalRevenue += $invNet;
            $totalTaxCollected += $invTax;
            $totalPaidRevenue += min($invNet, max(0.0, (float) ($inv->paid_amount ?? 0)));

            if ($invDiscount > 0) {
                if ($inv->discount) {
                    $recordDiscount('d_'.$inv->discount->id, $inv->discount->name, $inv->discount->code, $invDiscount);
                } else {
                    $recordDiscount('d_manual', __('Manual Discount'), null, $invDiscount);
                }
            }

            if ($invTax > 0) {
                if ($inv->tax) {
                    $recordTax('t_'.$inv->tax->id, $inv->tax->name, $inv->tax->formattedRate(), $invTax);
                } else {
                    $rateLabel = ! empty($inv->tax_rate) ? ((float) $inv->tax_rate.'%') : __('Manual');
                    $recordTax('t_manual', __('Manual Tax'), $rateLabel, $invTax);
                }
            }

            $devices = $inv->repair?->repairDevices ?? collect();
            foreach ($devices as $dev) {
                foreach ($dev->repairItems as $item) {
                    $qty = (int) ($item->qty ?? 1);
                    $purchasePrice = (float) ($item->productVariant?->purchase_price ?? 0);
                    $totalCogs += ($qty * $purchasePrice);
                }
            }
        }

        // 1.b Pendapatan dan HPP dari Penjualan Langsung POS
        $posSaleQuery = Sale::query()
            ->completed()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->with(['items', 'discount', 'tax']);

        $posSales = $posSaleQuery->get();

        foreach ($posSales as $s) {
            $sSub = max(0.0, (float) ($s->subtotal ?? 0));
            $sDisc = max(0.0, (float) ($s->discount_amount ?? 0));
            $sTax = max(0.0, (float) ($s->tax_amount ?? 0));
            $sNet = max(0.0, $sSub - $sDisc);

            $grossRevenue += $sSub;
            $totalDiscount += $sDisc;
            $totalRevenue += $sNet;
            $totalPaidRevenue += $sNet; // Transaksi POS 'completed' sudah terbayar lunas (di luar pajak)
            $totalTaxCollected += $sTax;

            if ($sDisc > 0) {
                if ($s->discount) {
                    $recordDiscount('d_'.$s->discount->id, $s->discount->name, $s->discount->code, $sDisc);
                } else {
                    $recordDiscount('d_manual', __('Manual Discount'), null, $sDisc);
                }
            }

            if ($sTax > 0) {
                if ($s->tax) {
                    $recordTax('t_'.$s->tax->id, $s->tax->name, $s->tax->formattedRate(), $sTax);
                } else {
                    $recordTax('t_manual', __('Manual Tax'), __('Manual'), $sTax);
                }
            }

            foreach ($s->items as $sItem) {
                $qty = (int) ($sItem->qty ?? 1);
                $costPrice = (float) ($sItem->cost_price ?? 0);
                $totalCogs += ($qty * $costPrice);
            }
        }

        $grossProfit = $totalRevenue - $totalCogs;
        $grossMarginPct = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0;

        // 2. Beban Operasional Toko
        $expenseQuery = FinanceExpense::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->with('account');

        $expenses = $expenseQuery->get();
        $totalOperatingExpenses = (float) $expenses->sum('amount');

        $netProfit = $grossProfit - $totalOperatingExpenses;
        $netMarginPct = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;

        // Distribusi Beban Operasional per Akun / Kategori
        $expenseCategories = [];
        foreach ($expenses->groupBy(fn ($e) => $e->account?->name ?? __('Others')) as $catName => $items) {
            $catSum = (float) $items->sum('amount');
            $catPct = $totalOperatingExpenses > 0 ? round(($catSum / $totalOperatingExpenses) * 100, 1) : 0;
            $expenseCategories[] = [
                'name' => $catName,
                'amount' => $catSum,
                'percentage' => $catPct,
            ];
        }
        usort($expenseCategories, fn($a, $b) => $b['amount'] <=> $a['amount']);

        $discountBreakdown = array_values($discountGroups);
        usort($discountBreakdown, fn($a, $b) => $b['amount'] <=> $a['amount']);

        $taxBreakdown = array_values($taxGroups);
        usort($taxBreakdown, fn($a, $b) => $b['amount'] <=> $a['amount']);

        return [
            'summary' => [
                'gross_revenue' => $grossRevenue,
                'total_discount' => $totalDiscount,
                'total_revenue' => $totalRevenue,
                'total_paid_revenue' => $totalPaidRevenue,
                'total_tax_collected' => $totalTaxCollected,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'total_operating_expenses' => $totalOperatingExpenses,
                'net_profit' => $netProfit,
                'net_margin_pct' => $netMarginPct,
            ],
            'expense_breakdown' => $expenseCategories,
            'discount_breakdown' => $discountBreakdown,
            'tax_breakdown' => $taxBreakdown,
        ];
    }

    /**
     * 3. Laporan Buku Piutang Pelanggan (Customer Receivables)
     */
    public function getCustomerReceivablesReport(array $filters): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $query = RepairInvoice::query()
            ->unpaid()
            ->forBranch($branchId)
            ->betweenDates($dateFrom, $dateTo)
            ->with([
                'repair.client',
                'repair.branch',
                'repairPayments',
            ])
            ->latest('invoice_date');

        $invoices = $query->get();

        $totalReceivables = (float) $invoices->sum('remaining_amount');
        $totalInvoiceAmount = (float) $invoices->sum('grand_total');
        $totalPaidAmount = (float) $invoices->sum('paid_amount');
        $overdueCount = 0;
        $overdueAmount = 0;

        $today = Carbon::today();
        $rows = [];

        foreach ($invoices as $inv) {
            $rem = (float) $inv->remaining_amount;
            $client = $inv->repair?->client;
            $dueDate = $inv->due_date ? Carbon::parse($inv->due_date) : null;
            $isOverdue = $dueDate && $dueDate->lt($today);

            if ($isOverdue) {
                $overdueCount++;
                $overdueAmount += $rem;
            }

            // WhatsApp formatting (0812 -> 62812)
            $rawWa = $client?->whatsapp ?: $client?->phone;
            $cleanWa = preg_replace('/[^0-9]/', '', (string) $rawWa);
            if (str_starts_with($cleanWa, '0')) {
                $cleanWa = '62' . substr($cleanWa, 1);
            }

            $waMessage = rawurlencode(__("Hello :name,\n\nWe are reaching out from :store regarding your unpaid service invoice for ticket :code with a remaining balance of Rp :amount.\nPlease confirm or complete payment. Thank you!", [
                'name' => $client?->name ?? __('Customer'),
                'store' => tenant('name') ?? __('Service Center'),
                'code' => $inv->repair?->code ?? '-',
                'amount' => number_format($rem, 0, ',', '.'),
            ]));

            $rows[] = [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number ?: "INV-{$inv->id}",
                'repair_code' => $inv->repair?->code ?? '-',
                'client_name' => $client?->name ?? __('Walk-in Customer'),
                'client_phone' => $client?->phone ?: '-',
                'client_whatsapp' => $client?->whatsapp ?: '-',
                'wa_link' => $cleanWa ? "https://wa.me/{$cleanWa}?text={$waMessage}" : null,
                'branch_name' => $inv->repair?->branch?->name ?? '-',
                'invoice_date' => $inv->invoice_date ? Carbon::parse($inv->invoice_date)->format('d/m/Y') : '-',
                'due_date' => $dueDate ? $dueDate->format('d/m/Y') : '-',
                'is_overdue' => $isOverdue,
                'days_overdue' => $isOverdue ? $dueDate->diffInDays($today) : 0,
                'grand_total' => (float) $inv->grand_total,
                'paid_amount' => (float) $inv->paid_amount,
                'remaining_amount' => $rem,
                'status' => $inv->status,
            ];
        }

        // Urutkan yang jatuh tempo (overdue) paling lama di posisi paling atas
        usort($rows, function ($a, $b) {
            if ($a['is_overdue'] === $b['is_overdue']) {
                return $b['remaining_amount'] <=> $a['remaining_amount'];
            }
            return $a['is_overdue'] ? -1 : 1;
        });

        $recoveryRate = $totalInvoiceAmount > 0 ? round(($totalPaidAmount / $totalInvoiceAmount) * 100, 1) : 0;

        return [
            'summary' => [
                'total_receivables' => $totalReceivables,
                'total_invoices_count' => count($rows),
                'total_invoice_amount' => $totalInvoiceAmount,
                'total_paid_amount' => $totalPaidAmount,
                'recovery_rate' => $recoveryRate,
                'overdue_count' => $overdueCount,
                'overdue_amount' => $overdueAmount,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * 4. Laporan Buku Hutang Supplier (Supplier Payables)
     */
    public function getSupplierPayablesReport(array $filters): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $supplierId = $filters['supplier_id'] ?? null;

        $query = PurchaseOrder::query()
            ->unpaid()
            ->forBranch($branchId)
            ->betweenDates($dateFrom, $dateTo)
            ->forSupplier($supplierId)
            ->with([
                'supplier',
                'branch',
            ])
            ->latest('date');

        $pos = $query->get();

        $totalPayables = (float) $pos->sum('remaining_amount');
        $totalPoValue = (float) $pos->sum('total');
        $totalPaidToSuppliers = (float) $pos->sum('paid_amount');

        $rows = [];
        foreach ($pos as $po) {
            $rows[] = [
                'id' => $po->id,
                'code' => $po->code,
                'date' => Carbon::parse($po->date)->format('d/m/Y'),
                'supplier_name' => $po->supplier?->name ?? __('General Supplier'),
                'supplier_phone' => $po->supplier?->phone ?: '-',
                'branch_name' => $po->branch?->name ?? '-',
                'total' => (float) $po->total,
                'paid_amount' => (float) $po->paid_amount,
                'remaining_amount' => (float) $po->remaining_amount,
                'status' => strtoupper($po->status),
            ];
        }

        // Urutkan berdasarkan sisa hutang terbesar
        usort($rows, fn($a, $b) => $b['remaining_amount'] <=> $a['remaining_amount']);

        return [
            'summary' => [
                'total_payables' => $totalPayables,
                'total_pos_count' => count($rows),
                'total_po_value' => $totalPoValue,
                'total_paid_to_suppliers' => $totalPaidToSuppliers,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * 5. Laporan Beban & Pengeluaran Toko (Operating Expenses)
     */
    public function getExpensesReport(array $filters): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $paymentMethodId = $filters['payment_method_id'] ?? null;

        $query = FinanceExpense::query()
            ->betweenDates($dateFrom, $dateTo)
            ->forBranch($branchId)
            ->forPaymentMethod($paymentMethodId)
            ->with([
                'account',
                'paymentMethod',
                'branch',
                'creator',
            ])
            ->latest('date');

        $expenses = $query->get();
        $totalExpenses = (float) $expenses->sum('amount');

        $rows = [];
        foreach ($expenses as $e) {
            $rows[] = [
                'id' => $e->id,
                'date' => Carbon::parse($e->date)->format('d/m/Y'),
                'reference_number' => $e->reference_number ?: "EXP-{$e->id}",
                'branch_name' => $e->branch?->name ?? '-',
                'category_name' => $e->account?->name ?? __('Store Operations'),
                'payment_method_name' => $e->paymentMethod?->name ?? __('Store Cash'),
                'description' => $e->description,
                'amount' => (float) $e->amount,
                'created_by' => $e->creator?->name ?? '-',
            ];
        }

        // Kategori breakdown
        $categories = [];
        foreach ($expenses->groupBy(fn ($e) => $e->account?->name ?? __('Others')) as $name => $items) {
            $sum = (float) $items->sum('amount');
            $pct = $totalExpenses > 0 ? round(($sum / $totalExpenses) * 100, 1) : 0;
            $categories[] = [
                'name' => $name,
                'amount' => $sum,
                'percentage' => $pct,
                'count' => $items->count(),
            ];
        }
        usort($categories, fn($a, $b) => $b['amount'] <=> $a['amount']);

        return [
            'summary' => [
                'total_expenses' => $totalExpenses,
                'total_transactions' => count($rows),
                'top_category_name' => $categories[0]['name'] ?? '-',
                'top_category_amount' => $categories[0]['amount'] ?? 0,
                'top_category_pct' => $categories[0]['percentage'] ?? 0,
            ],
            'categories' => $categories,
            'rows' => $rows,
        ];
    }

    /**
     * 6. Stream Export CSV (UTF-8 BOM)
     */
    public function exportCsv(string $tab, array $filters): StreamedResponse
    {
        $filename = __('finance-report').'-'.ucfirst($tab).'-'.date('Ymd-His').'.csv';

        // Muat data laporan sebelum mengembalikan StreamedResponse agar query tenant selesai
        // sebelum terminating hook menutup koneksi DB tenant (konsisten dengan HR/Inventory report).
        $data = match ($tab) {
            'profit_loss' => $this->getProfitLossReport($filters),
            'receivables' => $this->getCustomerReceivablesReport($filters),
            'payables' => $this->getSupplierPayablesReport($filters),
            'expenses' => $this->getExpensesReport($filters),
            default => $this->getCashFlowReport($filters),
        };

        return response()->streamDownload(function () use ($tab, $data) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM untuk kompatibilitas instan dengan Microsoft Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            switch ($tab) {
                case 'profit_loss':
                    fputcsv($handle, [__('Profit & Loss Item'), __('Amount (Rp)'), __('Notes')]);
                    fputcsv($handle, [__('Gross Sales'), $data['summary']['gross_revenue'], __('Total before discounts & taxes')]);
                    fputcsv($handle, [__('(-) Discounts'), -$data['summary']['total_discount'], __('Total promo & manual discounts')]);
                    fputcsv($handle, [__('(=) Net Revenue'), $data['summary']['total_revenue'], __('Net revenue excluding taxes')]);
                    fputcsv($handle, [__('(-) Cost of Goods Sold (COGS)'), -$data['summary']['total_cogs'], __('Cost of goods/parts sold')]);
                    fputcsv($handle, [__('(=) Gross Profit'), $data['summary']['gross_profit'], __('Margin: :pct%', ['pct' => $data['summary']['gross_margin_pct']])]);
                    fputcsv($handle, [__('(-) Total Store Operating Expenses'), -$data['summary']['total_operating_expenses'], __('Operating expenses')]);
                    fputcsv($handle, [__('(=) Net Operating Profit'), $data['summary']['net_profit'], __('Margin: :pct%', ['pct' => $data['summary']['net_margin_pct']])]);
                    fputcsv($handle, [__('[Non-Profit Info] Total Tax Collected'), $data['summary']['total_tax_collected'], __('Collected taxes (excluded from profit)')]);
                    fputcsv($handle, []);
                    fputcsv($handle, [__('Operating Expense Category Breakdown'), __('Amount (Rp)'), __('Percentage (%)')]);
                    foreach ($data['expense_breakdown'] as $c) {
                        fputcsv($handle, [$c['name'], $c['amount'], $c['percentage'].'%']);
                    }
                    fputcsv($handle, []);
                    fputcsv($handle, [__('Discount Summary'), __('Code'), __('Transactions'), __('Total Discount (Rp)')]);
                    foreach ($data['discount_breakdown'] as $d) {
                        fputcsv($handle, [$d['name'], $d['code'], $d['tx_count'], $d['amount']]);
                    }
                    fputcsv($handle, []);
                    fputcsv($handle, [__('Tax Collection Summary (Non-Profit)'), __('Rate'), __('Transactions'), __('Total Tax (Rp)')]);
                    foreach ($data['tax_breakdown'] as $t) {
                        fputcsv($handle, [$t['name'], $t['rate_label'], $t['tx_count'], $t['amount']]);
                    }
                    break;

                case 'receivables':
                    fputcsv($handle, [__('Invoice No.'), __('Ticket Code'), __('Customer Name'), __('WhatsApp No.'), __('Branch'), __('Invoice Date'), __('Due Date'), __('Due Status'), __('Total Bill (Rp)'), __('Paid (Rp)'), __('Remaining Receivable (Rp)')]);
                    foreach ($data['rows'] as $r) {
                        fputcsv($handle, [
                            $r['invoice_number'],
                            $r['repair_code'],
                            $r['client_name'],
                            $r['client_whatsapp'],
                            $r['branch_name'],
                            $r['invoice_date'],
                            $r['due_date'],
                            $r['is_overdue'] ? __('Overdue') : __('Current'),
                            $r['grand_total'],
                            $r['paid_amount'],
                            $r['remaining_amount'],
                        ]);
                    }
                    break;

                case 'payables':
                    fputcsv($handle, [__('PO Code'), __('PO Date'), __('Supplier Name'), __('Phone No.'), __('Branch'), __('Total Purchase (Rp)'), __('Paid (Rp)'), __('Remaining Payable (Rp)'), __('Status')]);
                    foreach ($data['rows'] as $p) {
                        fputcsv($handle, [
                            $p['code'],
                            $p['date'],
                            $p['supplier_name'],
                            $p['supplier_phone'],
                            $p['branch_name'],
                            $p['total'],
                            $p['paid_amount'],
                            $p['remaining_amount'],
                            $p['status'],
                        ]);
                    }
                    break;

                case 'expenses':
                    fputcsv($handle, [__('Reference No.'), __('Date'), __('Branch'), __('Expense Category'), __('Payment Method'), __('Description'), __('Amount (Rp)'), __('Recorded By')]);
                    foreach ($data['rows'] as $e) {
                        fputcsv($handle, [
                            $e['reference_number'],
                            $e['date'],
                            $e['branch_name'],
                            $e['category_name'],
                            $e['payment_method_name'],
                            $e['description'],
                            $e['amount'],
                            $e['created_by'],
                        ]);
                    }
                    break;

                case 'cashflow':
                default:
                    fputcsv($handle, [__('Date'), __('Flow Type'), __('Reference / Transaction No.'), __('Transaction Description'), __('Branch'), __('Payment Method'), __('Amount (Rp)')]);
                    foreach ($data['rows'] as $row) {
                        fputcsv($handle, [
                            $row['date'],
                            $row['type_label'],
                            $row['reference'],
                            $row['description'],
                            $row['branch'],
                            $row['method'],
                            ($row['type'] === 'in' ? '+' : '-').$row['amount'],
                        ]);
                    }
                    break;
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
