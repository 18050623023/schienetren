<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        {{ __('Inventory & Warehouse Report') }} - 
        {{ match($tab) {
            'movements' => __('Stock Card & Movements'),
            'opnames' => __('Opname Discrepancies'),
            'transfers' => __('Branch Transfers'),
            'purchases' => __('PO Procurement'),
            default => __('Stock Valuation'),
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
        table, th, td {
            border: 1px solid #444;
        }
        th, td {
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            text-align: center;
        }
        .signature {
            width: 220px;
        }
        .signature div {
            margin-top: 55px;
            border-bottom: 1px solid #333;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none;
            }
            @page {
                size: A4 portrait;
                margin: 1.5cm;
            }
        }
    </style>
</head>
@php
    $brandLogoUrl = tenant_brand_logo_url();
    $primaryColor = tenant_primary_color() ?? '#2563eb';
@endphp
<body onload="window.print()">
    <div class="container">
        <div class="no-print" style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center;">
            <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer; background: {{ $primaryColor }}; color: #fff; border: none; border-radius: 4px; font-weight: bold;">
                {{ __('Print Document') }}
            </button>
            <span style="color: #666; font-size: 11px;">{{ __('Use browser print (Ctrl+P) to save as PDF') }}</span>
        </div>

        <div class="header">
            @if ($brandLogoUrl)
                <img src="{{ $brandLogoUrl }}" alt="{{ settingTenant('brand_name', 'Logo') }}" style="max-height: 48px; max-width: 180px; object-fit: contain; margin-bottom: 6px;">
            @endif
            <h1>
                {{ settingTenant('brand_name', 'SCHIENETREN') }}
            </h1>
            <h2>
                {{ match($tab) {
                    'movements' => __('STOCK CARD & ITEM MOVEMENT REPORT'),
                    'opnames' => __('STOCK OPNAME DISCREPANCY AUDIT REPORT'),
                    'transfers' => __('INTER-BRANCH STOCK TRANSFER REPORT'),
                    'purchases' => __('SUPPLIER PROCUREMENT & PURCHASE ORDER (PO) REPORT'),
                    default => __('WAREHOUSE INVENTORY VALUATION & ASSET REPORT'),
                } }}
            </h2>
        </div>

        <div class="meta-box">
            <div>
                <strong>{{ __('Branch') }}:</strong> {{ $branch?->name ?? __('All Branches') }}<br>
                <strong>{{ __('Product') }}:</strong> {{ $product?->name ?? __('All Products / Spare Parts') }}
            </div>
            <div style="text-align: right;">
                @if ($tab !== 'valuation')
                    <strong>{{ __('Period') }}:</strong> {{ \Carbon\Carbon::parse($filters['date_from'] ?? now()->startOfMonth())->format('d/m/Y') }} {{ __('to') }} {{ \Carbon\Carbon::parse($filters['date_to'] ?? now()->endOfMonth())->format('d/m/Y') }}<br>
                @endif
                <strong>{{ __('Printed At') }}:</strong> {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>

        {{-- TAB 1: VALUASI STOK --}}
        @if ($tab === 'valuation')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('SKU') }}</th>
                        <th>{{ __('Product & Variant') }}</th>
                        <th>{{ __('Category / Brand') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-center">{{ __('Stock') }}</th>
                        <th class="text-right">{{ __('Cost Price (COGS)') }}</th>
                        <th class="text-right">{{ __('Sale Price') }}</th>
                        <th class="text-right">{{ __('Total Cost Value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $index => $r)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $r['sku'] }}</td>
                            <td class="font-bold">{{ $r['product_name'] }}</td>
                            <td>{{ $r['brand'] }} / {{ $r['category'] }}</td>
                            <td>{{ $r['branch'] }}</td>
                            <td class="text-center font-bold">{{ $r['stock'] }} {{ $r['unit'] }}</td>
                            <td class="text-right">Rp {{ number_format($r['purchase_price'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($r['sale_price'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($r['total_cost'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">{{ __('No stock inventory data.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- TAB 2: MUTASI STOK --}}
        @if ($tab === 'movements')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Transaction Time') }}</th>
                        <th>{{ __('Product & Variant') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-center">{{ __('Direction') }}</th>
                        <th class="text-center">{{ __('Quantity') }}</th>
                        <th>{{ __('Source') }}</th>
                        <th>{{ __('Notes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['movements'] ?? [] as $index => $m)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $m->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="font-bold">{{ $m->product?->name ?? __('Product') }} {{ $m->productVariant?->name ?? '' }}</td>
                            <td>{{ $m->branch?->name ?? '-' }}</td>
                            <td class="text-center font-bold">{{ mb_strtoupper(__(ucfirst($m->direction))) }}</td>
                            <td class="text-center font-bold">{{ $m->direction === 'in' ? '+' : '-' }}{{ $m->quantity }}</td>
                            <td>{{ class_basename($m->source_type ?? __('Manual')) }}</td>
                            <td>{{ $m->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">{{ __('No stock movement history in this period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- TAB 3: STOCK OPNAME --}}
        @if ($tab === 'opnames')
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Reference No.') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Product') }}</th>
                        <th class="text-center">{{ __('System Stock') }}</th>
                        <th class="text-center">{{ __('Physical') }}</th>
                        <th class="text-center">{{ __('Difference') }}</th>
                        <th class="text-right">{{ __('Variance Value') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php $hasOp = false; @endphp
                    @foreach ($reportData['opnames'] ?? [] as $op)
                        @foreach ($op->items as $item)
                            @php
                                $hasOp = true;
                                $diff = (int) $item->difference;
                                $cost = (float) ($item->productVariant?->purchase_price ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $op->date?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $op->reference }}</td>
                                <td>{{ $op->branch?->name ?? '-' }}</td>
                                <td class="font-bold">{{ $item->product?->name ?? '-' }} {{ $item->productVariant?->name ?? '' }}</td>
                                <td class="text-center">{{ $item->system_qty }}</td>
                                <td class="text-center font-bold">{{ $item->actual_qty }}</td>
                                <td class="text-center font-bold">{{ $diff > 0 ? '+' : '' }}{{ $diff }}</td>
                                <td class="text-right font-bold">Rp {{ number_format(abs($diff * $cost), 0, ',', '.') }}</td>
                                <td class="text-center">{{ mb_strtoupper(__(ucfirst($op->status))) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    @if (!$hasOp)
                        <tr>
                            <td colspan="9" class="text-center">{{ __('No stock opname discrepancy audit data in this period.') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endif

        {{-- TAB 4: TRANSFER ANTAR CABANG --}}
        @if ($tab === 'transfers')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Transfer Code') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Sender Branch') }}</th>
                        <th>{{ __('Destination Branch') }}</th>
                        <th class="text-center">{{ __('Total Units') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['transfers'] ?? [] as $index => $t)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="font-bold">{{ $t->code }}</td>
                            <td>{{ \Carbon\Carbon::parse($t->date)->format('d/m/Y') }}</td>
                            <td>{{ $t->fromBranch?->name ?? '-' }}</td>
                            <td class="font-bold">{{ $t->toBranch?->name ?? '-' }}</td>
                            <td class="text-center font-bold">{{ __(':count Qty', ['count' => $t->items->sum('quantity')]) }}</td>
                            <td class="text-center font-bold">{{ mb_strtoupper(__(ucwords(str_replace('_', ' ', $t->status)))) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">{{ __('No inter-branch stock transfers.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- TAB 5: PENGADAAN & PO --}}
        @if ($tab === 'purchases')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('PO Code') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Supplier') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-right">{{ __('Total Purchase') }}</th>
                        <th class="text-right">{{ __('Paid Amount') }}</th>
                        <th class="text-right">{{ __('Remaining Debt') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['purchases'] ?? [] as $index => $p)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="font-bold">{{ $p->code }}</td>
                            <td>{{ \Carbon\Carbon::parse($p->date)->format('d/m/Y') }}</td>
                            <td class="font-bold">{{ $p->supplier?->name ?? '-' }}</td>
                            <td>{{ $p->branch?->name ?? '-' }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($p->paid_amount, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($p->remaining_amount, 0, ',', '.') }}</td>
                            <td class="text-center font-bold">{{ mb_strtoupper(__(ucwords(str_replace('_', ' ', $p->status)))) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">{{ __('No supplier purchase data in this period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="footer">
            <div class="signature">
                {{ __('Warehouse / Logistics Staff,') }}
                <div>{{ auth('tenant')->user()?->name ?? '..................................' }}</div>
            </div>
            <div class="signature">
                {{ __('Acknowledged & Approved By,') }}<br>
                ({{ __('Branch Manager / Owner') }})
                <div>..................................</div>
            </div>
        </div>
    </div>
</body>
</html>
