<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Pickup Note') }} - {{ $repair->code }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .col {
            width: 48%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table, th, td {
            border: 1px solid #333;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            text-align: center;
        }
        .signature {
            width: 200px;
        }
        .signature div {
            margin-top: 60px;
            border-bottom: 1px solid #333;
        }
        .notes {
            font-size: 11px;
            margin-top: 20px;
            border: 1px dashed #333;
            padding: 10px;
        }
        @media print {
            body {
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
@php
    $brandLogoUrl = tenant_brand_logo_url();
    $primaryColor = tenant_primary_color() ?? '#f59e0b';
@endphp
<body onload="window.print()">
{{-- <body > --}}
    <div class="container">
        <div class="no-print" style="margin-bottom: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer; background: {{ $primaryColor }}; color: #fff; border: none; border-radius: 4px; font-weight: bold;">{{ __('Print Note') }}</button>
        </div>

        <div class="header">
            {{-- @dd() --}}
            @if ($brandLogoUrl)
                <img src="{{ $brandLogoUrl }}" alt="{{ settingTenant('brand_name', 'Logo') }}" style="max-height: 52px; max-width: 180px; object-fit: contain; margin-bottom: 6px;">
            @endif
            <h1>{{ __('Pickup & Warranty Note') }}</h1>
            <p>{{settingTenant("brand_name", "Schienetren") }} Cabang {{ $repair->branch?->name ?? settingTenant('brand_name', 'Cabang Utama') }}</p>
        </div>

        <div class="row">
            <div class="col">
                <strong>{{ __('Client Information') }}:</strong><br>
                {{ __('Name') }}: {{ $repair->client?->name }}<br>
                {{ __('Phone/WA') }}: {{ $repair->client?->phone ?? $repair->client?->whatsapp }}<br>
                {{ __('Address') }}: {{ $repair->client?->address ?? '-' }}
            </div>
            <div class="col">
                <strong>{{ __('Repair Information') }}:</strong><br>
                {{ __('Code') }}: <strong>{{ $repair->code }}</strong><br>
                {{ __('Received Date') }}: {{ $repair->created_at->format('d/m/Y H:i') }}<br>
                {{ __('Received By') }}: {{ $repair->receivedBy?->name ?? '-' }}<br>
                {{ __('Status') }}: {{ $repair->status->getLabel() ?? $repair->status }}
            </div>
        </div>

        <strong>{{ __('Device Details') }}:</strong>
        <table>
            <thead>
                <tr>
                    <th>{{ __('No.') }}</th>
                    <th>{{ __('Device') }}</th>
                    <th>{{ __('Serial Number') }}</th>
                    <th>{{ __('Accessories') }}</th>
                    <th>{{ __('Complaint') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($repair->repairDevices as $index => $device)
                {{-- @dd($device) --}}
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $device->deviceType?->name." ". $device->brand?->name. " ". $device->model ?? __('Device') }}</td>
                    <td>{{ $device->serial_number ?? '-' }}</td>
                    <td>{{ $device->accessories ?? '-' }}</td>
                    <td>{{ $device->complaint ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($repair->notes)
        <div style="margin-bottom: 20px;">
            <strong>{{ __('Additional Notes') }}:</strong><br>
            {{ $repair->notes }}
        </div>
        @endif

        <div class="notes">
            <strong>{{ __('TERMS AND CONDITIONS (WARRANTY & PICKUP)') }}:</strong>
            <div style="margin-top: 5px; line-height: 1.4; white-space: pre-line;">{{ settingTenant('repair_terms_and_conditions', "1. Nota ini adalah bukti sah pengambilan perangkat. Harap dibawa saat mengambil perangkat.\n2. Garansi berlaku sesuai dengan kesepakatan jenis perbaikan dan tidak berlaku untuk kerusakan akibat kelalaian pengguna (jatuh, kena air, dll).\n3. Perangkat yang tidak diambil lebih dari " . settingTenant('repair_uncollected_days_limit', 30) . " hari sejak pemberitahuan selesai, di luar tanggung jawab kami.\n4. Segel garansi yang rusak atau robek akan membatalkan garansi.") }}</div>
        </div>

        <div class="footer">
            <div class="signature">
                {{ __('Sincerely,') }}<br>
                ({{ __('Receiver / Technician') }})
                <div>{{ $repair->receivedBy?->name ?? '.......................' }}</div>
            </div>
            <div class="signature">
                {{ __('Client,') }}<br>
                ({{ __('Device Owner') }})
                <div>{{ $repair->client?->name ?? '.......................' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
