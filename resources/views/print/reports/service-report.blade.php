<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        {{ __('Service & Analytics Report') }} - 
        {{ match($tab) {
            'technicians' => __('Technician Performance & Commissions'),
            'fault_trends' => __('Fault & Device Trends'),
            'crm' => __('Customer Analytics & CRM'),
            'warranty' => __('Warranty Claims & RMA'),
            default => __('Service Operations'),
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
            font-size: 14px;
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
            <h1>{{ settingTenant('brand_name') ?: (tenant('name') ?? 'SCHIENETREN SERVICE & REPAIR') }}</h1>
            <h2>
                {{ match($tab) {
                    'technicians' => __('TECHNICIAN PERFORMANCE & COMMISSIONS REPORT'),
                    'fault_trends' => __('FAULT & DEVICE TRENDS REPORT'),
                    'crm' => __('CUSTOMER ANALYTICS & CRM REPORT'),
                    'warranty' => __('WARRANTY CLAIMS & RMA RETURNS REPORT'),
                    default => __('SERVICE TICKET OPERATIONS REPORT'),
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
                @if ($receivedBy ?? null)
                    <strong>{{ __('Received By') }}:</strong> {{ $receivedBy->name }}<br>
                @endif
                @if ($technician)
                    <strong>{{ __('Technician') }}:</strong> {{ $technician->employee?->name ?? '-' }}<br>
                @endif
                @if ($brand)
                    <strong>{{ __('Brand') }}:</strong> {{ $brand->name }}<br>
                @endif
                <strong>{{ __('Printed At') }}:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i:s') }}
            </div>
        </div>

        @php
            $summary = $reportData['summary'] ?? [];
        @endphp

        {{-- TAB 1: OPERASIONAL --}}
        @if ($tab === 'operations')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Tickets') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_tickets'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Delivered') }}</div>
                    <div class="kpi-val">{{ number_format($summary['delivered_count'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Average TAT') }}</div>
                    <div class="kpi-val">{{ $summary['avg_tat_days'] ?? 0 }} {{ __('Days') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Revenue') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Ticket No.') }}</th>
                        <th>{{ __('Entry Date') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Device Details') }}</th>
                        <th>{{ __('Technician') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Cost (Rp)') }}</th>
                        <th class="text-center">{{ __('Duration') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $r)
                        <tr>
                            <td class="font-bold">{{ $r['code'] }}</td>
                            <td>{{ $r['date'] }}</td>
                            <td>{{ $r['client_name'] }}</td>
                            <td>{{ $r['branch_name'] }}</td>
                            <td>{{ $r['devices_summary'] }}</td>
                            <td>{{ $r['technicians'] }}</td>
                            <td>{{ $r['status_label'] }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($r['grand_total'], 0, ',', '.') }}</td>
                            <td class="text-center">{{ $r['tat_days'] !== null ? __(':days d', ['days' => $r['tat_days']]) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center">{{ __('No service ticket data.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 2: TEKNISI --}}
        @elseif ($tab === 'technicians')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Active Technicians') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_technicians'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Assigned') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_jobs_assigned'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Success Rate') }}</div>
                    <div class="kpi-val">{{ $summary['overall_success_rate'] ?? 0 }}%</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Commission') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_commission_paid'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Technician Name') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-center">{{ __('Assigned') }}</th>
                        <th class="text-center">{{ __('Completed') }}</th>
                        <th class="text-center">{{ __('In Progress') }}</th>
                        <th class="text-center">{{ __('Canceled') }}</th>
                        <th class="text-center">{{ __('Success Rate') }}</th>
                        <th class="text-center">{{ __('Avg. Duration') }}</th>
                        <th class="text-right">{{ __('Total Commission (Rp)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $t)
                        <tr>
                            <td class="font-bold">{{ $t['technician_name'] }}</td>
                            <td>{{ $t['branch_name'] }}</td>
                            <td class="text-center">{{ $t['total_assigned'] }}</td>
                            <td class="text-center">{{ $t['completed_count'] }}</td>
                            <td class="text-center">{{ $t['in_progress_count'] }}</td>
                            <td class="text-center">{{ $t['canceled_count'] }}</td>
                            <td class="text-center font-bold">{{ $t['success_rate'] }}%</td>
                            <td class="text-center">{{ __(':days d', ['days' => $t['avg_tat_days']]) }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($t['total_commission'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center">{{ __('No technician performance data.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 3: TREN KERUSAKAN --}}
        @elseif ($tab === 'fault_trends')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Units Analyzed') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_devices'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Top Brand') }}</div>
                    <div class="kpi-val">{{ $summary['top_brand'] ?? '-' }} ({{ $summary['top_brand_pct'] ?? 0 }}%)</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Top Device Type') }}</div>
                    <div class="kpi-val">{{ $summary['top_device_type'] ?? '-' }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Top Model') }}</div>
                    <div class="kpi-val">{{ $summary['top_model'] ?? '-' }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>{{ __('Device Model / Series') }}</th>
                        <th class="text-center">{{ __('Case Count') }}</th>
                        <th class="text-center">{{ __('Percentage') }}</th>
                        <th>{{ __('Sample Issues / Complaints') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['top_models'] ?? [] as $idx => $m)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="font-bold">{{ $m['model'] }}</td>
                            <td class="text-center font-bold">{{ $m['count'] }}</td>
                            <td class="text-center">{{ $m['percentage'] }}%</td>
                            <td>{{ $m['sample_problems'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">{{ __('No device data.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 4: CRM --}}
        @elseif ($tab === 'crm')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Unique Customers') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_unique_clients'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Repeat Rate') }}</div>
                    <div class="kpi-val">{{ $summary['repeat_rate'] ?? 0 }}%</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Avg. Spend / Customer') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['avg_spend_per_client'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total CRM Service Revenue') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Customer Name') }}</th>
                        <th>{{ __('Phone/WA') }}</th>
                        <th>{{ __('Address') }}</th>
                        <th class="text-center">{{ __('Tickets') }}</th>
                        <th class="text-center">{{ __('Total Units') }}</th>
                        <th class="text-right">{{ __('Total Spend (LTV)') }}</th>
                        <th class="text-center">{{ __('First Visit') }}</th>
                        <th class="text-center">{{ __('Last Visit') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $c)
                        <tr>
                            <td class="font-bold">{{ $c['name'] }}</td>
                            <td>{{ $c['whatsapp'] !== '-' ? $c['whatsapp'] : $c['phone'] }}</td>
                            <td>{{ $c['address'] }}</td>
                            <td class="text-center">{{ $c['ticket_count'] }}</td>
                            <td class="text-center">{{ $c['device_count'] }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($c['total_spend'], 0, ',', '.') }}</td>
                            <td class="text-center">{{ $c['first_visit'] }}</td>
                            <td class="text-center">{{ $c['last_visit'] }}</td>
                            <td class="text-center">{{ $c['is_repeat'] ? __('Loyal Customer') : __('New Customer') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center">{{ __('No customer data.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- TAB 5: GARANSI --}}
        @elseif ($tab === 'warranty')
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Claims') }}</div>
                    <div class="kpi-val">{{ number_format($summary['total_claims'] ?? 0) }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('RMA Rate') }}</div>
                    <div class="kpi-val">{{ $summary['rma_rate'] ?? 0 }}%</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Completed / Rejected') }}</div>
                    <div class="kpi-val">{{ $summary['completed_count'] ?? 0 }} / {{ $summary['rejected_count'] ?? 0 }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">{{ __('Total Refunds') }}</div>
                    <div class="kpi-val">Rp {{ number_format($summary['total_refund'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ __('Claim Date') }}</th>
                        <th>{{ __('Original Ticket') }}</th>
                        <th>{{ __('New RMA Ticket') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Part / Service') }}</th>
                        <th>{{ __('Complaint / Issue') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-right">{{ __('Refund (Rp)') }}</th>
                        <th>{{ __('Handler') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $w)
                        <tr>
                            <td>{{ $w['claim_date'] }}</td>
                            <td class="font-bold">{{ $w['original_ticket'] }}</td>
                            <td class="font-bold">{{ $w['new_ticket'] }}</td>
                            <td>{{ $w['client_name'] }}</td>
                            <td>{{ $w['item_name'] }}</td>
                            <td>{{ $w['problems'] }}</td>
                            <td>{{ $w['status_label'] }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($w['refund_amount'], 0, ',', '.') }}</td>
                            <td>{{ $w['handler_name'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center">{{ __('No warranty claims.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- Kolom Tanda Tangan Pengesahan --}}
        <div class="footer-signatures">
            <div class="signature-box">
                <div>{{ __('Prepared By,') }}</div>
                <div class="signature-line"></div>
                <div>{{ __('Head Technician / CS') }}</div>
            </div>
            <div class="signature-box">
                <div>{{ __('Acknowledged By,') }}</div>
                <div class="signature-line"></div>
                <div>{{ __('Manager / Director') }}</div>
            </div>
        </div>
    </div>
</body>
</html>
