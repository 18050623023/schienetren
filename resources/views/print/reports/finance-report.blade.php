<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        {{ __('Financial Report') }} - 
        {{ match($tab) {
            'profit_loss' => __('Operating Profit & Loss'),
            'receivables' => __('Customer Receivables Ledger'),
            'payables' => __('Supplier Payables Ledger'),
            'expenses' => __('Store Operating Expenses'),
            default => __('Cash Flow & Cashier Ledger'),
        } }}
    </title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #222;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 950px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header h2 {
            margin: 4px 0 0;
            font-size: 13px;
            font-weight: normal;
            color: #555;
        }
        .meta-box {
            display: flex;
            justify-content: space-between;
            margin-bottom: 16px;
            background: #fafafa;
            border: 1px solid #ddd;
            padding: 10px 14px;
            border-radius: 4px;
        }
        .meta-box div {
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th, table td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
        }
        table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .kpi-grid {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
        }
        .kpi-card {
            flex: 1;
            border: 1px solid #ddd;
            background: #fbfbfb;
            padding: 8px 12px;
            border-radius: 4px;
            text-align: center;
        }
        .kpi-title {
            font-size: 9px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 4px;
        }
        .kpi-val {
            font-size: 13px;
            font-weight: bold;
            color: #111;
        }
        .footer-signatures {
            margin-top: 36px;
            display: flex;
            justify-content: space-between;
            padding: 0 40px;
        }
        .signature-box {
            text-align: center;
            width: 180px;
        }
        .signature-line {
            margin-top: 55px;
            border-bottom: 1px solid #333;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
@php
    $brandLogoUrl = tenant_brand_logo_url();
    $primaryColor = tenant_primary_color() ?? '#2563eb';
@endphp
<body>
    <div class="container">
        {{-- Tombol Cetak Browser --}}
        <div class="no-print" style="margin-bottom: 16px; text-align: right;">
            <button onclick="window.print()" style="padding: 6px 14px; font-size: 12px; cursor: pointer; background: {{ $primaryColor }}; color: #fff; border: none; border-radius: 4px;">
                {{ __('Print / Save PDF') }}
            </button>
        </div>

        {{-- Header Dokumen --}}
        <div class="header">
            @if ($brandLogoUrl)
                <img src="{{ $brandLogoUrl }}" alt="{{ settingTenant('brand_name', 'Logo') }}" style="max-height: 48px; max-width: 180px; object-fit: contain; margin-bottom: 6px;">
            @endif
            <h1>{{ settingTenant('brand_name') ?: (tenant('name') ?? 'SCHIENETREN FINANCE & ERP') }}</h1>
            <h2>
                {{ match($tab) {
                    'profit_loss' => __('OPERATING PROFIT & LOSS REPORT (SIMPLE P&L)'),
                    'receivables' => __('CUSTOMER RECEIVABLES LEDGER REPORT'),
                    'payables' => __('SUPPLIER PAYABLES LEDGER REPORT (PO)'),
                    'expenses' => __('STORE OPERATING EXPENSES REPORT'),
                    default => __('CASH IN & OUT FLOW REPORT'),
                } }}
            </h2>
        </div>

        {{-- Meta Filter Info --}}
        <div class="meta-box">
            <div>
                <strong>{{ __('Branch') }}:</strong> {{ $branch?->name ?? __('All Branches') }}<br>
                <strong>{{ __('Period') }}:</strong> 
                {{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : __('Start') }} 
                {{ __('to') }} 
                {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') : __('End') }}
            </div>
            <div style="text-align: right;">
                @if ($paymentMethod)
                    <strong>{{ __('Payment Method') }}:</strong> {{ $paymentMethod->name }}<br>
                @endif
                <strong>{{ __('Printed At') }}:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i:s') }}
            </div>
        </div>

        @php
            $summary = $reportData['summary'] ?? [];
        @endphp

        {{-- TAB 1: ARUS KAS --}}
        @if ($tab === 'cashflow')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Cash In') }}</div>
                    <div class="kpi-val" style="color: #16a34a;">Rp {{ number_format($summary['total_cash_in'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Cash Out') }}</div>
                    <div class="kpi-val" style="color: #dc2626;">Rp {{ number_format($summary['total_cash_out'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Net Cash Flow') }}</div>
                    <div class="kpi-val" style="color: #2563eb;">Rp {{ number_format($summary['net_cash_flow'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Transactions') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_transactions'] ?? 0) }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Time') }}</th>
                        <th>{{ __('Flow Type') }}</th>
                        <th>{{ __('Reference No.') }}</th>
                        <th>{{ __('Transaction Description') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Payment Method') }}</th>
                        <th class="text-right">{{ __('Amount (Rp)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $r)
                        <tr>
                            <td>{{ $r['date'] }}</td>
                            <td class="font-bold {{ $r['type'] === 'in' ? 'color: #16a34a;' : 'color: #dc2626;' }}">{{ $r['type_label'] }}</td>
                            <td class="font-bold">{{ $r['reference'] }}</td>
                            <td>{{ $r['description'] }}</td>
                            <td>{{ $r['branch'] }}</td>
                            <td>{{ $r['method'] }}</td>
                            <td class="text-right font-bold {{ $r['type'] === 'in' ? 'color: #16a34a;' : 'color: #dc2626;' }}">
                                {{ $r['type'] === 'in' ? '+' : '-' }}Rp {{ number_format($r['amount'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">{{ __('No cash transactions.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 2: LABA RUGI --}}
        @elseif ($tab === 'profit_loss')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Net Revenue') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Discount Deduction') }}</div>
                    <div class="kpi-val" style="color: #dc2626;">Rp {{ number_format($summary['total_discount'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Cost of Goods Sold (COGS)') }}</div>
                    <div class="kpi-val" style="color: #d97706;">Rp {{ number_format($summary['total_cogs'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Net Operating Profit') }}</div>
                    <div class="kpi-val" style="color: #16a34a;">Rp {{ number_format($summary['net_profit'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Tax (Non-Profit)') }}</div>
                    <div class="kpi-val" style="color: #0284c7;">Rp {{ number_format($summary['total_tax_collected'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Financial Line Item') }}</th>
                        <th class="text-right">{{ __('Amount (Rp)') }}</th>
                        <th>{{ __('Description / Percentage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-bold">{{ __('Gross Sales') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($summary['gross_revenue'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Total transactions before discounts & tax') }}</td>
                    </tr>
                    <tr>
                        <td>{{ __('(-) Total Discounts') }}</td>
                        <td class="text-right" style="color: #dc2626;">-Rp {{ number_format($summary['total_discount'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Total master promos & manual discounts') }}</td>
                    </tr>
                    <tr style="background: #f5f5f5;">
                        <td class="font-bold">{{ __('(=) Net Revenue') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('100.0% net revenue (excluding tax)') }}</td>
                    </tr>
                    <tr>
                        <td>{{ __('(-) Cost of Goods Sold (COGS)') }}</td>
                        <td class="text-right" style="color: #dc2626;">-Rp {{ number_format($summary['total_cogs'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Cost of goods / spare parts sold') }}</td>
                    </tr>
                    <tr style="background: #f5f5f5;">
                        <td class="font-bold">{{ __('(=) Gross Profit') }}</td>
                        <td class="text-right font-bold" style="color: #2563eb;">Rp {{ number_format($summary['gross_profit'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Gross Margin: :pct%', ['pct' => $summary['gross_margin_pct'] ?? 0]) }}</td>
                    </tr>
                    <tr>
                        <td>{{ __('(-) Total Store Operating Expenses') }}</td>
                        <td class="text-right" style="color: #dc2626;">-Rp {{ number_format($summary['total_operating_expenses'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Total store operating expenses') }}</td>
                    </tr>
                    <tr style="background: #eef2ff;">
                        <td class="font-bold">{{ __('(=) Net Operating Profit') }}</td>
                        <td class="text-right font-bold" style="color: #16a34a; font-size: 11px;">Rp {{ number_format($summary['net_profit'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Net Margin: :pct%', ['pct' => $summary['net_margin_pct'] ?? 0]) }}</td>
                    </tr>
                    <tr style="background: #f0f9ff;">
                        <td class="font-bold" style="color: #0369a1;">{{ __('[Non-Profit Info] Total Tax Collected') }}</td>
                        <td class="text-right font-bold" style="color: #0369a1;">Rp {{ number_format($summary['total_tax_collected'] ?? 0, 0, ',', '.') }}</td>
                        <td>{{ __('Tax collected / payable (excluded from profit)') }}</td>
                    </tr>
                </tbody>
            </table>

            <h3 style="font-size: 11px; margin-top: 18px; margin-bottom: 6px;">{{ __('Store Operating Expense Breakdown') }}</h3>
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Expense Category') }}</th>
                        <th class="text-right">{{ __('Amount (Rp)') }}</th>
                        <th class="text-center">{{ __('Percentage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['expense_breakdown'] ?? [] as $eb)
                        <tr>
                            <td class="font-bold">{{ $eb['name'] }}</td>
                            <td class="text-right">Rp {{ number_format($eb['amount'], 0, ',', '.') }}</td>
                            <td class="text-center">{{ $eb['percentage'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center">{{ __('No expense breakdown.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h3 style="font-size: 11px; margin-top: 18px; margin-bottom: 6px;">{{ __('Discount Summary') }}</h3>
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Discount / Promo Name') }}</th>
                        <th>{{ __('Code') }}</th>
                        <th class="text-center">{{ __('Transactions') }}</th>
                        <th class="text-right">{{ __('Total Discount (Rp)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['discount_breakdown'] ?? [] as $disc)
                        <tr>
                            <td class="font-bold">{{ $disc['name'] }}</td>
                            <td>{{ $disc['code'] }}</td>
                            <td class="text-center">{{ $disc['tx_count'] }}</td>
                            <td class="text-right">Rp {{ number_format($disc['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('No discounts applied in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h3 style="font-size: 11px; margin-top: 18px; margin-bottom: 6px;">{{ __('Tax Collection Summary (Non-Profit)') }}</h3>
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Tax Name') }}</th>
                        <th>{{ __('Rate') }}</th>
                        <th class="text-center">{{ __('Transactions') }}</th>
                        <th class="text-right">{{ __('Total Tax (Rp)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['tax_breakdown'] ?? [] as $tx)
                        <tr>
                            <td class="font-bold">{{ $tx['name'] }}</td>
                            <td>{{ $tx['rate_label'] }}</td>
                            <td class="text-center">{{ $tx['tx_count'] }}</td>
                            <td class="text-right">Rp {{ number_format($tx['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('No taxes collected in this period.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 3: PIUTANG --}}
        @elseif ($tab === 'receivables')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Outstanding Receivables') }}</div>
                    <div class="kpi-val" style="color: #dc2626;">Rp {{ number_format($summary['total_receivables'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Overdue Receivables') }}</div>
                    <div class="kpi-val" style="color: #d97706;">Rp {{ number_format($summary['overdue_amount'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Recovery Rate') }}</div>
                    <div class="kpi-val" style="color: #16a34a;">{{ $summary['recovery_rate'] ?? 0 }}%</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Unpaid Invoices') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_invoices_count'] ?? 0) }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Invoice No.') }}</th>
                        <th>{{ __('Service Ticket') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Phone/WA') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Invoice Date') }}</th>
                        <th>{{ __('Due Date') }}</th>
                        <th class="text-right">{{ __('Total Bill') }}</th>
                        <th class="text-right">{{ __('Paid Amount') }}</th>
                        <th class="text-right">{{ __('Remaining Receivable (Rp)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $r)
                        <tr>
                            <td class="font-bold">{{ $r['invoice_number'] }}</td>
                            <td>{{ $r['repair_code'] }}</td>
                            <td class="font-bold">{{ $r['client_name'] }}</td>
                            <td>{{ $r['client_whatsapp'] !== '-' ? $r['client_whatsapp'] : $r['client_phone'] }}</td>
                            <td>{{ $r['branch_name'] }}</td>
                            <td>{{ $r['invoice_date'] }}</td>
                            <td>{{ $r['due_date'] }} {{ $r['is_overdue'] ? '(' . __('Overdue') . ')' : '' }}</td>
                            <td class="text-right">Rp {{ number_format($r['grand_total'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($r['paid_amount'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold" style="color: #dc2626;">Rp {{ number_format($r['remaining_amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center">{{ __('No customer receivables.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 4: HUTANG SUPPLIER --}}
        @elseif ($tab === 'payables')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Remaining Supplier Payables') }}</div>
                    <div class="kpi-val" style="color: #dc2626;">Rp {{ number_format($summary['total_payables'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total PO Purchase Value') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_po_value'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Paid by Store') }}</div>
                    <div class="kpi-val" style="color: #16a34a;">Rp {{ number_format($summary['total_paid_to_suppliers'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Unpaid POs') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_pos_count'] ?? 0) }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('PO Code') }}</th>
                        <th>{{ __('PO Date') }}</th>
                        <th>{{ __('Supplier Name') }}</th>
                        <th>{{ __('Contact') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-right">{{ __('Purchase Total') }}</th>
                        <th class="text-right">{{ __('Paid Amount') }}</th>
                        <th class="text-right">{{ __('Remaining Payable (Rp)') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $p)
                        <tr>
                            <td class="font-bold">{{ $p['code'] }}</td>
                            <td>{{ $p['date'] }}</td>
                            <td class="font-bold">{{ $p['supplier_name'] }}</td>
                            <td>{{ $p['supplier_phone'] }}</td>
                            <td>{{ $p['branch_name'] }}</td>
                            <td class="text-right">Rp {{ number_format($p['total'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($p['paid_amount'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold" style="color: #dc2626;">Rp {{ number_format($p['remaining_amount'], 0, ',', '.') }}</td>
                            <td class="text-center font-bold">{{ $p['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center">{{ __('No supplier payables.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 5: BIAYA OPERASIONAL --}}
        @elseif ($tab === 'expenses')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Operating Expenses') }}</div>
                    <div class="kpi-val" style="color: #dc2626;">Rp {{ number_format($summary['total_expenses'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Top Expense Category') }}</div>
                    <div class="kpi-val">{{ $summary['top_category_name'] ?? '-' }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Expense Categories Count') }}</div>
                    <div class="kpi-val">{{ count($reportData['categories'] ?? []) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Expense Receipts') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_transactions'] ?? 0) }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Reference No.') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Expense Category') }}</th>
                        <th>{{ __('Payment Method') }}</th>
                        <th>{{ __('Details') }}</th>
                        <th class="text-right">{{ __('Amount (Rp)') }}</th>
                        <th>{{ __('Recorded By') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $e)
                        <tr>
                            <td>{{ $e['date'] }}</td>
                            <td class="font-bold">{{ $e['reference_number'] }}</td>
                            <td>{{ $e['branch_name'] }}</td>
                            <td class="font-bold">{{ $e['category_name'] }}</td>
                            <td>{{ $e['payment_method_name'] }}</td>
                            <td>{{ $e['description'] }}</td>
                            <td class="text-right font-bold" style="color: #dc2626;">Rp {{ number_format($e['amount'], 0, ',', '.') }}</td>
                            <td>{{ $e['created_by'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">{{ __('No operating expense records.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- Kolom Tanda Tangan Pengesahan --}}
        <div class="footer-signatures">
            <div class="signature-box">
                <div>{{ __('Prepared By,') }}</div>
                <div class="signature-line"></div>
                <div>{{ __('Finance Staff / Department') }}</div>
            </div>
            <div class="signature-box">
                <div>{{ __('Acknowledged By,') }}</div>
                <div class="signature-line"></div>
                <div>{{ __('Store Manager / Owner') }}</div>
            </div>
        </div>
    </div>
</body>
</html>
