<x-filament-panels::page>
    {{-- Form Filter Terpadu --}}
    <form wire:submit.prevent class="space-y-4">
        {{ $this->form }}
    </form>

    {{-- Navigasi Tab & Tombol Aksi (Export / Print) --}}
    <div class="flex flex-col lg:flex-row items-center justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-3">
        {{-- Tab Switcher --}}
        <div class="flex flex-wrap items-center gap-1 bg-gray-100 dark:bg-gray-800 p-1 rounded-xl">
            <button
                type="button"
                wire:click="setTab('operations')"
                class="px-3 py-1.5 text-xs sm:text-sm font-medium rounded-lg transition-all {{ $activeTab === 'operations' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
            >
                <div class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="w-4 h-4" />
                    <span>{{ __('Service Operations') }}</span>
                </div>
            </button>

            <button
                type="button"
                wire:click="setTab('technicians')"
                class="px-3 py-1.5 text-xs sm:text-sm font-medium rounded-lg transition-all {{ $activeTab === 'technicians' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
            >
                <div class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-user-group" class="w-4 h-4" />
                    <span>{{ __('Technician Performance & Commissions') }}</span>
                </div>
            </button>

            <button
                type="button"
                wire:click="setTab('fault_trends')"
                class="px-3 py-1.5 text-xs sm:text-sm font-medium rounded-lg transition-all {{ $activeTab === 'fault_trends' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
            >
                <div class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-chart-bar" class="w-4 h-4" />
                    <span>{{ __('Fault & Device Trends') }}</span>
                </div>
            </button>

            <button
                type="button"
                wire:click="setTab('crm')"
                class="px-3 py-1.5 text-xs sm:text-sm font-medium rounded-lg transition-all {{ $activeTab === 'crm' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
            >
                <div class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-users" class="w-4 h-4" />
                    <span>{{ __('Customer Analytics & CRM') }}</span>
                </div>
            </button>

            <button
                type="button"
                wire:click="setTab('warranty')"
                class="px-3 py-1.5 text-xs sm:text-sm font-medium rounded-lg transition-all {{ $activeTab === 'warranty' ? 'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' }}"
            >
                <div class="flex items-center gap-1.5">
                    <x-filament::icon icon="heroicon-o-shield-check" class="w-4 h-4" />
                    <span>{{ __('Warranty Claims & RMA') }}</span>
                </div>
            </button>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2 w-full lg:w-auto justify-end">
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
        $summary = $reportData['summary'] ?? [];
    @endphp

    {{-- KONTEN TAB 1: OPERASIONAL SERVIS --}}
    @if ($activeTab === 'operations')
        <div class="space-y-6">
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Incoming Tickets') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_tickets'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':count total devices', ['count' => number_format($summary['total_devices'] ?? 0)]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Delivered') }}</div>
                    <div class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ number_format($summary['delivered_count'] ?? 0) }}</div>
                    <div class="text-xs text-success-600 mt-0.5">{{ __(':rate% completion rate', ['rate' => $summary['completion_rate'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Average Turnaround Time (TAT)') }}</div>
                    <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mt-1">{{ $summary['avg_tat_days'] ?? 0 }} <span class="text-sm font-normal text-gray-500">{{ __('Days') }}</span></div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':count tickets in progress', ['count' => $summary['in_service_count'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Service Revenue') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Paid: Rp :amount', ['amount' => number_format($summary['total_paid'] ?? 0, 0, ',', '.')]) }}</div>
                </div>
            </div>

            {{-- Table --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Service Ticket Details') }}</h3>
                    <span class="text-xs text-gray-500">{{ __(':count Tickets Found', ['count' => count($reportData['rows'] ?? [])]) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">{{ __('Ticket No.') }}</th>
                                <th class="px-4 py-3">{{ __('Entry Date') }}</th>
                                <th class="px-4 py-3">{{ __('Customer') }}</th>
                                <th class="px-4 py-3">{{ __('Branch') }}</th>
                                <th class="px-4 py-3">{{ __('Device Details') }}</th>
                                <th class="px-4 py-3">{{ __('Technician') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Cost (Rp)') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Duration') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($reportData['rows'] ?? [] as $row)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-3 font-semibold text-primary-600 dark:text-primary-400">{{ $row['code'] }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $row['date'] }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $row['client_name'] }}</div>
                                        <div class="text-gray-400 text-[11px]">{{ $row['client_phone'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $row['branch_name'] }}</td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 max-w-xs truncate" title="{{ $row['devices_summary'] }}">
                                        {{ $row['devices_summary'] }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $row['technicians'] }}</td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$row['status_color']">
                                            {{ $row['status_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white">
                                        Rp {{ number_format($row['grand_total'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-500">
                                        {{ $row['tat_days'] !== null ? __(':days days', ['days' => $row['tat_days']]) : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No service tickets match the selected filter.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 2: KINERJA & KOMISI TEKNISI --}}
    @if ($activeTab === 'technicians')
        <div class="space-y-6">
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Active Technicians') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_technicians'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Assignments in this period') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Units Handled') }}</div>
                    <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mt-1">{{ number_format($summary['total_jobs_assigned'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':count units completed successfully', ['count' => number_format($summary['total_completed'] ?? 0)]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Success Rate') }}</div>
                    <div class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $summary['overall_success_rate'] ?? 0 }}%</div>
                    <div class="text-xs text-success-600 mt-0.5">{{ __('Successful completion ratio') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Technician Commissions') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">Rp {{ number_format($summary['total_commission_paid'] ?? 0, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Accumulated commissions this period') }}</div>
                </div>
            </div>

            {{-- Table --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Technician Productivity & Commission List') }}</h3>
                    <span class="text-xs text-gray-500">{{ __(':count Technicians', ['count' => count($reportData['rows'] ?? [])]) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">{{ __('Technician Name') }}</th>
                                <th class="px-4 py-3">{{ __('Branch') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Assigned') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Completed') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('In Progress') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Canceled / Failed') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Success Rate') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Avg. Duration') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Total Commission') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($reportData['rows'] ?? [] as $row)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $row['technician_name'] }}</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $row['branch_name'] }}</td>
                                    <td class="px-4 py-3 text-center font-medium">{{ $row['total_assigned'] }}</td>
                                    <td class="px-4 py-3 text-center text-success-600 font-semibold">{{ $row['completed_count'] }}</td>
                                    <td class="px-4 py-3 text-center text-warning-600">{{ $row['in_progress_count'] }}</td>
                                    <td class="px-4 py-3 text-center text-danger-600">{{ $row['canceled_count'] }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <x-filament::badge :color="$row['success_rate'] >= 80 ? 'success' : ($row['success_rate'] >= 50 ? 'warning' : 'danger')">
                                            {{ $row['success_rate'] }}%
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-500">{{ __(':days days', ['days' => $row['avg_tat_days']]) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">
                                        Rp {{ number_format($row['total_commission'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No technician performance data in this period.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 3: TREN KERUSAKAN & PERANGKAT --}}
    @if ($activeTab === 'fault_trends')
        <div class="space-y-6">
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Units Analyzed') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_devices'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':count different brands', ['count' => $summary['total_brands'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Top Brand') }}</div>
                    <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mt-1">{{ $summary['top_brand'] ?? '-' }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':pct% of total units', ['pct' => $summary['top_brand_pct'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Top Device Type') }}</div>
                    <div class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $summary['top_device_type'] ?? '-' }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Dominant device category') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Top Model') }}</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white mt-1 truncate" title="{{ $summary['top_model'] ?? '-' }}">
                        {{ $summary['top_model'] ?? '-' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Most frequently serviced') }}</div>
                </div>
            </div>

            {{-- 2-Column Grid: Brand Distribution & Device Type Distribution --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Distribusi Brand --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm space-y-3">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center justify-between">
                        <span>{{ __('Distribution by Brand') }}</span>
                        <span class="text-xs text-gray-500">{{ __(':count Brands', ['count' => count($reportData['brands'] ?? [])]) }}</span>
                    </h3>
                    <div class="space-y-2 pt-1">
                        @forelse (array_slice($reportData['brands'] ?? [], 0, 7) as $b)
                            <div>
                                <div class="flex justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    <span>{{ $b['name'] }}</span>
                                    <span>{{ __(':count Units (:pct%)', ['count' => $b['count'], 'pct' => $b['percentage']]) }}</span>
                                </div>
                                <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2">
                                    <div class="bg-primary-500 h-2 rounded-full" style="width: {{ $b['percentage'] }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 py-4 text-center">{{ __('No brand data available yet.') }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Distribusi Tipe Perangkat --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm space-y-3">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white flex items-center justify-between">
                        <span>{{ __('Distribution by Device Type') }}</span>
                        <span class="text-xs text-gray-500">{{ __(':count Types', ['count' => count($reportData['types'] ?? [])]) }}</span>
                    </h3>
                    <div class="space-y-2 pt-1">
                        @forelse ($reportData['types'] ?? [] as $t)
                            <div>
                                <div class="flex justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                    <span>{{ $t['name'] }}</span>
                                    <span>{{ __(':count Units (:pct%)', ['count' => $t['count'], 'pct' => $t['percentage']]) }}</span>
                                </div>
                                <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2">
                                    <div class="bg-success-500 h-2 rounded-full" style="width: {{ $t['percentage'] }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 py-4 text-center">{{ __('No device type data available yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Table: Top Models --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Top 15 Most Frequently Serviced Device Models') }}</h3>
                    <span class="text-xs text-gray-500">{{ __('Fault Frequency Ranking') }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">{{ __('Device Model / Series') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Case Count') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Percentage') }}</th>
                                <th class="px-4 py-3">{{ __('Sample Issues / Common Complaints') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($reportData['top_models'] ?? [] as $idx => $m)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-3 font-semibold text-gray-400">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $m['model'] }}</td>
                                    <td class="px-4 py-3 text-center font-bold text-primary-600 dark:text-primary-400">{{ $m['count'] }}</td>
                                    <td class="px-4 py-3 text-center text-gray-500">{{ $m['percentage'] }}%</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400 max-w-md truncate" title="{{ $m['sample_problems'] }}">
                                        {{ $m['sample_problems'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No device unit data available for analysis.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 4: ANALITIK PELANGGAN & CRM --}}
    @if ($activeTab === 'crm')
        <div class="space-y-6">
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Unique Customers') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_unique_clients'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Customers served this period') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Repeat Customers') }}</div>
                    <div class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ number_format($summary['repeat_clients_count'] ?? 0) }}</div>
                    <div class="text-xs text-success-600 mt-0.5">{{ __(':rate% Repeat Rate (Loyalty)', ['rate' => $summary['repeat_rate'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Avg. Spend / Customer') }}</div>
                    <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mt-1">Rp {{ number_format($summary['avg_spend_per_client'] ?? 0, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Average Customer LTV') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total CRM Service Revenue') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Transaction value contribution') }}</div>
                </div>
            </div>

            {{-- Table --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Customer List & Retention Analytics (CRM)') }}</h3>
                    <span class="text-xs text-gray-500">{{ __('Sorted by Highest Spend') }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">{{ __('Customer Name') }}</th>
                                <th class="px-4 py-3">{{ __('WhatsApp Contact') }}</th>
                                <th class="px-4 py-3">{{ __('Address') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Total Tickets') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Total Units') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Total Spend (LTV)') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('First Visit') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Last Visit') }}</th>
                                <th class="px-4 py-3 text-center">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($reportData['rows'] ?? [] as $client)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $client['name'] }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-gray-600 dark:text-gray-300">{{ $client['whatsapp'] !== '-' ? $client['whatsapp'] : $client['phone'] }}</span>
                                            @if ($client['wa_link'])
                                                <a href="{{ $client['wa_link'] }}" target="_blank" class="text-success-600 hover:text-success-700 font-medium" title="{{ __('Send WhatsApp Message') }}">
                                                    <x-filament::icon icon="heroicon-m-chat-bubble-left-ellipsis" class="w-4 h-4 inline" />
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500 max-w-xs truncate" title="{{ $client['address'] }}">
                                        {{ $client['address'] }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-medium">{{ $client['ticket_count'] }}</td>
                                    <td class="px-4 py-3 text-center text-gray-500">{{ $client['device_count'] }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">
                                        Rp {{ number_format($client['total_spend'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-500">{{ $client['first_visit'] }}</td>
                                    <td class="px-4 py-3 text-center text-gray-500">{{ $client['last_visit'] }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($client['is_repeat'])
                                            <x-filament::badge color="success">{{ __('Loyal Customer') }}</x-filament::badge>
                                        @else
                                            <x-filament::badge color="gray">{{ __('New Customer') }}</x-filament::badge>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No customer data matches the selected filter.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- KONTEN TAB 5: KLAIM GARANSI & RMA --}}
    @if ($activeTab === 'warranty')
        <div class="space-y-6">
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Incoming Warranty Claims') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total_claims'] ?? 0) }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Warranty claims submitted this period') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Service Return Rate (RMA Rate)') }}</div>
                    <div class="text-2xl font-bold text-warning-600 dark:text-warning-400 mt-1">{{ $summary['rma_rate'] ?? 0 }}%</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('From :count completed repairs', ['count' => number_format($summary['delivered_repairs_count'] ?? 0)]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Completed vs Rejected Claims') }}</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">
                        <span class="text-success-600">{{ $summary['completed_count'] ?? 0 }}</span> / <span class="text-danger-600">{{ $summary['rejected_count'] ?? 0 }}</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __(':count still in progress', ['count' => $summary['pending_count'] ?? 0]) }}</div>
                </div>

                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="text-gray-500 dark:text-gray-400 text-xs font-medium uppercase">{{ __('Total Refunds') }}</div>
                    <div class="text-2xl font-bold text-danger-600 dark:text-danger-400 mt-1">Rp {{ number_format($summary['total_refund'] ?? 0, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">{{ __('Warranty refund compensation') }}</div>
                </div>
            </div>

            {{-- Table --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden shadow-sm">
                <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Warranty Claims & Return (RMA) List') }}</h3>
                    <span class="text-xs text-gray-500">{{ __(':count Claims', ['count' => count($reportData['rows'] ?? [])]) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-600 dark:text-gray-400 uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">{{ __('Claim Date') }}</th>
                                <th class="px-4 py-3">{{ __('Original Ticket') }}</th>
                                <th class="px-4 py-3">{{ __('New RMA Ticket') }}</th>
                                <th class="px-4 py-3">{{ __('Customer') }}</th>
                                <th class="px-4 py-3">{{ __('Part / Service') }}</th>
                                <th class="px-4 py-3">{{ __('Complaint / Issue') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Refund') }}</th>
                                <th class="px-4 py-3">{{ __('Handler') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($reportData['rows'] ?? [] as $claim)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-3 text-gray-500">{{ $claim['claim_date'] }}</td>
                                    <td class="px-4 py-3 font-semibold text-primary-600">{{ $claim['original_ticket'] }}</td>
                                    <td class="px-4 py-3 font-semibold text-warning-600">{{ $claim['new_ticket'] }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $claim['client_name'] }}</td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $claim['item_name'] }}</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-400 max-w-xs truncate" title="{{ $claim['problems'] }}">
                                        {{ $claim['problems'] }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-filament::badge :color="$claim['status_color']">
                                            {{ $claim['status_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold {{ $claim['refund_amount'] > 0 ? 'text-danger-600' : 'text-gray-500' }}">
                                        Rp {{ number_format($claim['refund_amount'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">{{ $claim['handler_name'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                        {{ __('No warranty claims submitted in this period.') }}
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
