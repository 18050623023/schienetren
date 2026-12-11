<x-filament-panels::page>
    {{-- Form Filter Terpadu --}}
    <form wire:submit.prevent class="space-y-4">
        {{ $this->form }}
    </form>

    {{-- Navigasi Tab & Tombol Aksi (Export / Print) --}}
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-3">
        {{-- Tab Switcher --}}
        @php
            $availableTabs = \App\Filament\Tenant\Pages\Reports\HrReportPage::availableTabs();
        @endphp
        <div class="flex items-center space-x-1 sm:space-x-2 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl">
            @if (in_array('attendance', $availableTabs, true))
                <button
                    type="button"
                    wire:click="setTab('attendance')"
                    class="px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'attendance' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                >
                    <div class="flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-clock" class="w-4 h-4" />
                        <span>{{ __('Attendance & Work Hours') }}</span>
                    </div>
                </button>
            @endif

            @if (in_array('leave', $availableTabs, true))
                <button
                    type="button"
                    wire:click="setTab('leave')"
                    class="px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'leave' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                >
                    <div class="flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-calendar-days" class="w-4 h-4" />
                        <span>{{ __('Leave & Time Off') }}</span>
                    </div>
                </button>
            @endif

            @if (in_array('payroll', $availableTabs, true))
                <button
                    type="button"
                    wire:click="setTab('payroll')"
                    class="px-4 py-2 text-sm font-medium rounded-lg transition-all {{ $activeTab === 'payroll' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
                >
                    <div class="flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-banknotes" class="w-4 h-4" />
                        <span>{{ __('Payroll & Commissions') }}</span>
                    </div>
                </button>
            @endif
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
            <x-filament::button
                wire:click="exportCsv"
                color="gray"
                icon="heroicon-o-arrow-down-tray"
                size="sm"
            >
                {{ __('Download CSV') }}
            </x-filament::button>

            <x-filament::button
                wire:click="printReport"
                color="primary"
                icon="heroicon-o-printer"
                size="sm"
            >
                {{ __('Print / Save PDF') }}
            </x-filament::button>
        </div>
    </div>

    @php
        $reportData = $this->reportData;
        $kpi = $reportData['kpi'] ?? [];
    @endphp

    {{-- KONTEN TAB 1: PRESENSI & JAM KERJA --}}
    @if ($activeTab === 'attendance')
        <div class="space-y-6">
            {{-- KPI Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Effective Attendance') }}</span>
                        <x-filament::icon icon="heroicon-o-check-circle" class="w-5 h-5 text-success-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ __(':count Days', ['count' => ($kpi['present_count'] ?? 0) + ($kpi['late_count'] ?? 0)]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('On Time: :count days', ['count' => $kpi['present_count'] ?? 0]) }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Total Late') }}</span>
                        <x-filament::icon icon="heroicon-o-exclamation-circle" class="w-5 h-5 text-warning-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-warning-600 dark:text-warning-400">
                        {{ __(':count Times', ['count' => $kpi['late_count'] ?? 0]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Accumulated: :minutes minutes', ['minutes' => number_format($kpi['late_minutes'] ?? 0)]) }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Total Overtime (OT)') }}</span>
                        <x-filament::icon icon="heroicon-o-clock" class="w-5 h-5 text-primary-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-primary-600 dark:text-primary-400">
                        {{ __(':hours Hours', ['hours' => number_format(($kpi['overtime_minutes'] ?? 0) / 60, 1)]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __(':minutes overtime minutes', ['minutes' => number_format($kpi['overtime_minutes'] ?? 0)]) }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Leave & Absent') }}</span>
                        <x-filament::icon icon="heroicon-o-user-minus" class="w-5 h-5 text-danger-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-danger-600 dark:text-danger-400">
                        {{ ($kpi['leave_count'] ?? 0) }} / {{ ($kpi['absent_count'] ?? 0) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Leave: :leave | Absent: :absent', ['leave' => $kpi['leave_count'] ?? 0, 'absent' => $kpi['absent_count'] ?? 0]) }}</p>
                </div>
            </div>

            {{-- Tabel Rincian Kehadiran per Karyawan --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('Attendance Summary per Employee') }}</h3>
                    <span class="text-xs text-gray-500">{{ __('Total: :count Employees', ['count' => count($reportData['rows'] ?? [])]) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500 dark:text-gray-400 font-medium">
                            <tr>
                                <th class="px-4 py-3">{{ __('No.') }}</th>
                                <th class="px-4 py-3">{{ __('Employee Name') }}</th>
                                <th class="px-4 py-3">{{ __('Branch') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('On Time') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Late') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Early Leave') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Overtime') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Leave/Time Off') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Absent') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('% Attendance') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($reportData['rows'] ?? [] as $index => $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-white">{{ $row['name'] }}</div>
                                        <div class="text-xs text-gray-400">{{ $row['code_pegawai'] }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $row['branch_name'] }}</td>
                                    <td class="px-4 py-3 text-center text-success-600 font-semibold">{{ __(':days d', ['days' => $row['present_days']]) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="{{ $row['late_days'] > 0 ? 'text-warning-600 font-semibold' : 'text-gray-400' }}">
                                            {{ __(':days d', ['days' => $row['late_days']]) }}
                                        </span>
                                        @if ($row['late_minutes'] > 0)
                                            <span class="text-xs text-gray-400 block">({{ $row['late_minutes'] }}m)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-500">
                                        {{ $row['early_minutes'] > 0 ? $row['early_minutes'] . 'm' : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-primary-600 font-medium">
                                        {{ $row['overtime_minutes'] > 0 ? __(':hours hrs', ['hours' => number_format($row['overtime_minutes'] / 60, 1)]) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400">
                                        {{ $row['leave_days'] > 0 ? __(':days d', ['days' => $row['leave_days']]) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="{{ $row['absent_days'] > 0 ? 'text-danger-600 font-bold' : 'text-gray-400' }}">
                                            {{ $row['absent_days'] > 0 ? __(':days d', ['days' => $row['absent_days']]) : '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $row['attendance_rate'] >= 90 ? 'bg-success-100 text-success-700 dark:bg-success-900/30 dark:text-success-400' : ($row['attendance_rate'] >= 75 ? 'bg-warning-100 text-warning-700 dark:bg-warning-900/30 dark:text-warning-400' : 'bg-danger-100 text-danger-700 dark:bg-danger-900/30 dark:text-danger-400') }}">
                                            {{ $row['attendance_rate'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No attendance data for the selected period and filter.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 2: CUTI & IZIN --}}
    @if ($activeTab === 'leave')
        <div class="space-y-6">
            {{-- KPI Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Total Requests') }}</span>
                        <x-filament::icon icon="heroicon-o-document-text" class="w-5 h-5 text-primary-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        {{ __(':count Requests', ['count' => $kpi['total_requests'] ?? 0]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Within filter period') }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Approved') }}</span>
                        <x-filament::icon icon="heroicon-o-check-circle" class="w-5 h-5 text-success-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-success-600 dark:text-success-400">
                        {{ __(':count Requests', ['count' => $kpi['approved_requests'] ?? 0]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Total days: :days days', ['days' => number_format($kpi['total_days_used'] ?? 0)]) }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Pending Approval') }}</span>
                        <x-filament::icon icon="heroicon-o-clock" class="w-5 h-5 text-warning-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-warning-600 dark:text-warning-400">
                        {{ __(':count Pending', ['count' => $kpi['pending_requests'] ?? 0]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Needs follow-up') }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Remaining Team Leave Quota') }}</span>
                        <x-filament::icon icon="heroicon-o-ticket" class="w-5 h-5 text-info-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-info-600 dark:text-info-400">
                        {{ __(':count Days', ['count' => number_format($kpi['total_quota_remaining'] ?? 0)]) }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Accumulated remaining quota') }}</p>
                </div>
            </div>

            {{-- Tabel Riwayat Pengajuan Cuti --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="p-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('Leave & Time Off Request History') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500 dark:text-gray-400 font-medium">
                            <tr>
                                <th class="px-4 py-3">{{ __('No.') }}</th>
                                <th class="px-4 py-3">{{ __('Employee Name') }}</th>
                                <th class="px-4 py-3">{{ __('Leave Type') }}</th>
                                <th class="px-4 py-3">{{ __('Date Range') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Duration') }}</th>
                                <th class="px-4 py-3">{{ __('Reason') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Status') }}</th>
                                <th class="px-4 py-3">{{ __('Approver') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($reportData['requests'] ?? [] as $index => $req)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                        {{ $req->employee?->user?->name ?? __('Employee #:id', ['id' => $req->employee_id]) }}
                                    </td>
                                    <td class="px-4 py-3">{{ $req->leaveType?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <div class="text-xs">
                                            {{ __(':start to :end', ['start' => \Carbon\Carbon::parse($req->start_date)->translatedFormat('d M Y'), 'end' => \Carbon\Carbon::parse($req->end_date)->translatedFormat('d M Y')]) }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center font-bold text-gray-900 dark:text-white">{{ __(':days days', ['days' => $req->total_days]) }}</td>
                                    <td class="px-4 py-3 max-w-xs truncate text-xs text-gray-500">{{ $req->reason }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $req->status === 'approved' ? 'bg-success-100 text-success-800 dark:bg-success-900/30 dark:text-success-400' : ($req->status === 'pending' ? 'bg-warning-100 text-warning-800 dark:bg-warning-900/30 dark:text-warning-400' : 'bg-danger-100 text-danger-800 dark:bg-danger-900/30 dark:text-danger-400') }}">
                                            {{ __(ucfirst($req->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        {{ $req->approvedBy?->name ?? $req->rejectedBy?->name ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No leave request history in this period.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tabel Sisa Kuota Cuti Karyawan --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="p-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('Employee Leave Quota Status') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500 dark:text-gray-400 font-medium">
                            <tr>
                                <th class="px-4 py-3">{{ __('No.') }}</th>
                                <th class="px-4 py-3">{{ __('Employee Name') }}</th>
                                <th class="px-4 py-3">{{ __('Leave Type') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Initial Quota') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Used') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Remaining Quota') }}</th>
                                <th class="px-4 py-3">{{ __('Quota Period') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($reportData['balances'] ?? [] as $index => $b)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                        {{ $b->employee?->user?->name ?? __('Employee #:id', ['id' => $b->employee_id]) }}
                                    </td>
                                    <td class="px-4 py-3">{{ $b->leaveType?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-center font-medium">{{ __(':days days', ['days' => $b->quota]) }}</td>
                                    <td class="px-4 py-3 text-center font-medium text-warning-600">{{ __(':days days', ['days' => $b->used]) }}</td>
                                    <td class="px-4 py-3 text-center font-bold text-success-600">{{ __(':days days', ['days' => $b->remaining]) }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        {{ __(':start to :end', ['start' => \Carbon\Carbon::parse($b->period_start)->translatedFormat('d M Y'), 'end' => \Carbon\Carbon::parse($b->period_end)->translatedFormat('d M Y')]) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No leave quota data recorded.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 3: PENGGAJIAN & KOMISI --}}
    @if ($activeTab === 'payroll')
        <div class="space-y-6">
            {{-- KPI Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Total Net Salary Expense') }}</span>
                        <x-filament::icon icon="heroicon-o-banknotes" class="w-5 h-5 text-primary-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-primary-600 dark:text-primary-400">
                        Rp {{ number_format($kpi['total_net_salary'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __(':count Payslips generated', ['count' => $kpi['total_slips'] ?? 0]) }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Total Basic Salary') }}</span>
                        <x-filament::icon icon="heroicon-o-wallet" class="w-5 h-5 text-gray-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($kpi['total_basic_salary'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Base salary component') }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Allowances & Commissions') }}</span>
                        <x-filament::icon icon="heroicon-o-arrow-trending-up" class="w-5 h-5 text-success-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-success-600 dark:text-success-400">
                        Rp {{ number_format($kpi['total_allowance'] ?? 0, 0, ',', '.') }}
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Includes technician commissions') }}</p>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">
                        <span>{{ __('Payment Status') }}</span>
                        <x-filament::icon icon="heroicon-o-credit-card" class="w-5 h-5 text-info-500" />
                    </div>
                    <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        <span class="text-success-600">{{ __(':count Paid', ['count' => $kpi['paid_count'] ?? 0]) }}</span> /
                        <span class="text-warning-600">{{ __(':count Draft', ['count' => $kpi['draft_count'] ?? 0]) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Total Deductions: Rp :amount', ['amount' => number_format($kpi['total_deduction'] ?? 0, 0, ',', '.')]) }}</p>
                </div>
            </div>

            {{-- Tabel Slip Gaji --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="p-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('Employee Payslip Details') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-xs uppercase text-gray-500 dark:text-gray-400 font-medium">
                            <tr>
                                <th class="px-4 py-3">{{ __('No.') }}</th>
                                <th class="px-4 py-3">{{ __('Period') }}</th>
                                <th class="px-4 py-3">{{ __('Employee Name') }}</th>
                                <th class="px-4 py-3">{{ __('Branch') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Basic Salary') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Allowances & Commissions') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Deductions') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Net Salary') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Payment Method') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($reportData['payrolls'] ?? [] as $index => $p)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $p->period }}</td>
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                        {{ $p->employee?->user?->name ?? __('Employee #:id', ['id' => $p->employee_id]) }}
                                    </td>
                                    <td class="px-4 py-3">{{ $p->branch?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">Rp {{ number_format($p->basic_salary, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-success-600 font-medium">+Rp {{ number_format($p->total_allowance, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right text-danger-600 font-medium">-Rp {{ number_format($p->total_deduction, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rp {{ number_format($p->net_salary, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center text-xs text-gray-500">{{ $p->paymentMethod?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold uppercase {{ $p->status === 'paid' ? 'bg-success-100 text-success-800 dark:bg-success-900/30 dark:text-success-400' : 'bg-warning-100 text-warning-800 dark:bg-warning-900/30 dark:text-warning-400' }}">
                                            {{ __(ucfirst($p->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No payslip data in this period.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Script untuk membuka jendela cetak di tab baru --}}
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-print-tab', (event) => {
                if (event.url) {
                    window.open(event.url, '_blank');
                }
            });
        });
    </script>
</x-filament-panels::page>
