<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        {{ __('HR Report') }} - 
        {{ match($tab) {
            'leave' => __('Leave & Time Off'),
            'payroll' => __('Payroll'),
            default => __('Attendance & Work Hours'),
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
                    'leave' => __('EMPLOYEE LEAVE & TIME OFF SUMMARY REPORT'),
                    'payroll' => __('PAYROLL & COMMISSION SUMMARY REPORT'),
                    default => __('ATTENDANCE & WORK HOURS SUMMARY REPORT'),
                } }}
            </h2>
        </div>

        <div class="meta-box">
            <div>
                <strong>{{ __('Branch') }}:</strong> {{ $branch?->name ?? __('All Branches') }}<br>
                <strong>{{ __('Employee') }}:</strong> {{ $employee?->user?->name ?? __('All Employees') }}
            </div>
            <div style="text-align: right;">
                @if ($tab === 'payroll')
                    <strong>{{ __('Payroll Period') }}:</strong> {{ $filters['period'] ?? date('Y-m') }}<br>
                @else
                    <strong>{{ __('Period') }}:</strong> {{ \Carbon\Carbon::parse($filters['date_from'] ?? now()->startOfMonth())->format('d/m/Y') }} {{ __('to') }} {{ \Carbon\Carbon::parse($filters['date_to'] ?? now()->endOfMonth())->format('d/m/Y') }}<br>
                @endif
                <strong>{{ __('Printed At') }}:</strong> {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>

        {{-- TAB 1: TABEL PRESENSI --}}
        @if ($tab === 'attendance')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Employee Name') }}</th>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-center">{{ __('Present') }}</th>
                        <th class="text-center">{{ __('On Time') }}</th>
                        <th class="text-center">{{ __('Late') }}</th>
                        <th class="text-center">{{ __('Early Leave') }}</th>
                        <th class="text-center">{{ __('Overtime') }}</th>
                        <th class="text-center">{{ __('Leave/Time Off') }}</th>
                        <th class="text-center">{{ __('Absent') }}</th>
                        <th class="text-right">{{ __('% Attendance') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] ?? [] as $index => $row)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="font-bold">{{ $row['name'] }}</td>
                            <td>{{ $row['code_pegawai'] }}</td>
                            <td>{{ $row['branch_name'] }}</td>
                            <td class="text-center">{{ __(':days d', ['days' => $row['present_days'] + $row['late_days']]) }}</td>
                            <td class="text-center">{{ __(':days d', ['days' => $row['present_days']]) }}</td>
                            <td class="text-center">
                                {{ __(':days d', ['days' => $row['late_days']]) }}
                                @if ($row['late_minutes'] > 0)
                                    ({{ $row['late_minutes'] }}m)
                                @endif
                            </td>
                            <td class="text-center">{{ $row['early_minutes'] > 0 ? $row['early_minutes'] . 'm' : '-' }}</td>
                            <td class="text-center">{{ $row['overtime_minutes'] > 0 ? __(':hours hrs', ['hours' => number_format($row['overtime_minutes'] / 60, 1)]) : '-' }}</td>
                            <td class="text-center">{{ $row['leave_days'] > 0 ? __(':days d', ['days' => $row['leave_days']]) : '-' }}</td>
                            <td class="text-center">{{ $row['absent_days'] > 0 ? __(':days d', ['days' => $row['absent_days']]) : '-' }}</td>
                            <td class="text-right font-bold">{{ $row['attendance_rate'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center">{{ __('No attendance data in this period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- TAB 2: TABEL CUTI & IZIN --}}
        @if ($tab === 'leave')
            <h3 style="font-size: 12px; margin: 10px 0 6px;">{{ __('Leave Request History for This Period') }}</h3>
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Employee Name') }}</th>
                        <th>{{ __('Leave Type') }}</th>
                        <th>{{ __('Date Range') }}</th>
                        <th class="text-center">{{ __('Duration') }}</th>
                        <th>{{ __('Reason') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th>{{ __('Approved/Rejected By') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['requests'] ?? [] as $index => $req)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="font-bold">{{ $req->employee?->user?->name ?? __('Employee #:id', ['id' => $req->employee_id]) }}</td>
                            <td>{{ $req->leaveType?->name ?? '-' }}</td>
                            <td>{{ \Carbon\Carbon::parse($req->start_date)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($req->end_date)->format('d/m/Y') }}</td>
                            <td class="text-center font-bold">{{ __(':days days', ['days' => $req->total_days]) }}</td>
                            <td>{{ $req->reason }}</td>
                            <td class="text-center font-bold">{{ mb_strtoupper(__(ucfirst($req->status))) }}</td>
                            <td>{{ $req->approvedBy?->name ?? $req->rejectedBy?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">{{ __('No leave data in this period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <h3 style="font-size: 12px; margin: 20px 0 6px;">{{ __('Remaining Employee Leave Quota') }}</h3>
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Employee Name') }}</th>
                        <th>{{ __('Leave Type') }}</th>
                        <th class="text-center">{{ __('Initial Quota') }}</th>
                        <th class="text-center">{{ __('Used') }}</th>
                        <th class="text-center">{{ __('Remaining Quota') }}</th>
                        <th>{{ __('Quota Period') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['balances'] ?? [] as $index => $b)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="font-bold">{{ $b->employee?->user?->name ?? __('Employee #:id', ['id' => $b->employee_id]) }}</td>
                            <td>{{ $b->leaveType?->name ?? '-' }}</td>
                            <td class="text-center">{{ __(':days days', ['days' => $b->quota]) }}</td>
                            <td class="text-center">{{ __(':days days', ['days' => $b->used]) }}</td>
                            <td class="text-center font-bold">{{ __(':days days', ['days' => $b->remaining]) }}</td>
                            <td>{{ \Carbon\Carbon::parse($b->period_start)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($b->period_end)->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">{{ __('No leave quota data recorded.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        {{-- TAB 3: TABEL PENGGAJIAN --}}
        @if ($tab === 'payroll')
            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">{{ __('No.') }}</th>
                        <th>{{ __('Period') }}</th>
                        <th>{{ __('Employee Name') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-right">{{ __('Basic Salary') }}</th>
                        <th class="text-right">{{ __('Allowances & Commissions') }}</th>
                        <th class="text-right">{{ __('Deductions') }}</th>
                        <th class="text-right">{{ __('Net Salary') }}</th>
                        <th class="text-center">{{ __('Payment Method') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['payrolls'] ?? [] as $index => $p)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="text-center">{{ $p->period }}</td>
                            <td class="font-bold">{{ $p->employee?->user?->name ?? __('Employee #:id', ['id' => $p->employee_id]) }}</td>
                            <td>{{ $p->branch?->name ?? '-' }}</td>
                            <td class="text-right">Rp {{ number_format($p->basic_salary, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($p->total_allowance, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($p->total_deduction, 0, ',', '.') }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($p->net_salary, 0, ',', '.') }}</td>
                            <td class="text-center">{{ $p->paymentMethod?->name ?? '-' }}</td>
                            <td class="text-center font-bold">{{ mb_strtoupper(__(ucfirst($p->status))) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center">{{ __('No payslip data in this period.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="footer">
            <div class="signature">
                {{ __('Prepared By,') }}<br>
                ({{ __('HR / Admin Department') }})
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
