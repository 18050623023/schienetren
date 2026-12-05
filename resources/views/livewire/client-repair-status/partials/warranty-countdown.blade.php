@php
    $deviceGroups = \App\Livewire\ClientRepairStatus::warrantyDeviceGroups(
        isset($getRecord) ? $getRecord() : ($repair ?? null)
    );
    $showDeviceHeaders = count($deviceGroups) > 1;
    $countdownUnits = [
        ['key' => 'days', 'label' => __('Days')],
        ['key' => 'hours', 'label' => __('Hours')],
        ['key' => 'minutes', 'label' => __('Minutes')],
        ['key' => 'seconds', 'label' => __('Seconds')],
    ];
@endphp

<div class="space-y-4">
    @foreach ($deviceGroups as $group)
        <div @class([
            'space-y-3',
            'rounded-xl border border-gray-200 dark:border-gray-700 p-3.5 bg-white dark:bg-gray-900/40' => $showDeviceHeaders,
        ])>
            @if ($showDeviceHeaders)
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-heroicon-m-device-phone-mobile class="w-4 h-4 shrink-0 text-primary-600 dark:text-primary-400" />
                        <span class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $group['device_label'] }}</span>
                        @if ($group['serial_number'])
                            <span class="text-xs font-mono text-gray-400 dark:text-gray-500">({{ $group['serial_number'] }})</span>
                        @endif
                    </div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                        {{ count($group['entries']) }} {{ __('Warranty') }}
                    </span>
                </div>
            @endif

            <div class="space-y-3">
                @foreach ($group['entries'] as $entry)
                    @php
                        $isRunning = $entry['is_running'];
                        $countdown = $entry['countdown'];
                        $countdownAccentClass = $entry['state'] === 'expiring_soon'
                            ? 'text-warning-600 dark:text-warning-400'
                            : 'text-primary-600 dark:text-primary-400';
                    @endphp

                    <div
                        @if ($isRunning)
                            x-data="{
                                endMs: {{ $entry['end_timestamp_ms'] }},
                                expired: false,
                                days: {{ $countdown['days'] }},
                                hours: '{{ $countdown['hours'] }}',
                                minutes: '{{ $countdown['minutes'] }}',
                                seconds: '{{ $countdown['seconds'] }}',
                                timer: null,
                                tick() {
                                    const diff = Math.floor((this.endMs - Date.now()) / 1000);
                                    if (diff <= 0) {
                                        this.expired = true;
                                        this.days = 0;
                                        this.hours = '00';
                                        this.minutes = '00';
                                        this.seconds = '00';
                                        if (this.timer) {
                                            clearInterval(this.timer);
                                            this.timer = null;
                                        }
                                        return;
                                    }
                                    this.days = Math.floor(diff / 86400);
                                    this.hours = String(Math.floor((diff % 86400) / 3600)).padStart(2, '0');
                                    this.minutes = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                                    this.seconds = String(diff % 60).padStart(2, '0');
                                },
                                init() {
                                    this.tick();
                                    this.timer = setInterval(() => this.tick(), 1000);
                                },
                                destroy() {
                                    if (this.timer) {
                                        clearInterval(this.timer);
                                        this.timer = null;
                                    }
                                }
                            }"
                        @endif
                        class="bg-gray-50 dark:bg-gray-800 rounded-xl p-4 border border-gray-100 dark:border-gray-700"
                    >
                        <!-- Header: Item / Repair Name + Filament Native Status Badges -->
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ $entry['item_title'] }}</h4>
                                    @if ($entry['variant_label'])
                                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">({{ $entry['variant_label'] }})</span>
                                    @endif
                                </div>
                                @if ($entry['duration_label'])
                                    <p class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">{{ $entry['duration_label'] }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                @if ($entry['has_active_claim'])
                                    <x-filament::badge color="info" icon="heroicon-m-wrench-screwdriver" size="sm">
                                        {{ __('Claim in Progress') }}
                                    </x-filament::badge>
                                @endif

                                @if ($isRunning)
                                    <span x-show="!expired">
                                        <x-filament::badge
                                            :color="$entry['state'] === 'expiring_soon' ? 'warning' : 'success'"
                                            icon="heroicon-m-shield-check"
                                            size="sm"
                                        >
                                            {{ $entry['state'] === 'expiring_soon' ? __('Expiring Soon') : __('Active') }}
                                        </x-filament::badge>
                                    </span>
                                    <span x-show="expired" x-cloak>
                                        <x-filament::badge color="danger" icon="heroicon-m-x-circle" size="sm">
                                            {{ __('Expired') }}
                                        </x-filament::badge>
                                    </span>
                                @elseif ($entry['state'] === 'expired')
                                    <x-filament::badge color="danger" icon="heroicon-m-x-circle" size="sm">
                                        {{ __('Expired') }}
                                    </x-filament::badge>
                                @elseif ($entry['state'] === 'void')
                                    <x-filament::badge color="danger" icon="heroicon-m-no-symbol" size="sm">
                                        {{ __('Void') }}
                                    </x-filament::badge>
                                @elseif ($entry['state'] === 'pending_delivery')
                                    <x-filament::badge color="primary" icon="heroicon-m-clock" size="sm">
                                        {{ __('Starts on Pickup') }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </div>

                        <!-- Body by State -->
                        @if ($isRunning)
                            <div x-show="!expired" class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700 space-y-3">
                                <!-- Live Countdown Grid (matching Filament & tenant primary theme) -->
                                <div class="grid grid-cols-4 gap-2">
                                    @foreach ($countdownUnits as $unit)
                                        <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2 py-2 text-center shadow-2xs">
                                            <div class="text-lg sm:text-xl font-extrabold tabular-nums {{ $countdownAccentClass }}" x-text="{{ $unit['key'] }}">{{ $countdown[$unit['key']] }}</div>
                                            <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ $unit['label'] }}</div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Remaining Warranty Progress Bar -->
                                <div>
                                    <div class="h-1.5 w-full rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all {{ $entry['state'] === 'expiring_soon' ? 'bg-warning-500' : 'bg-primary-600 dark:bg-primary-500' }}"
                                            style="width: {{ $entry['remaining_pct'] }}%"
                                        ></div>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        @if ($entry['start_label'])
                                            <span>{{ __('Started: :date', ['date' => $entry['start_label']]) }}</span>
                                        @endif
                                        @if ($entry['end_label'])
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ __('Valid until: :date', ['date' => $entry['end_label']]) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div x-show="expired" x-cloak class="mt-2.5 pt-2.5 border-t border-gray-200 dark:border-gray-700 text-xs text-danger-600 dark:text-danger-400 font-medium">
                                {{ __('Warranty period has ended.') }}
                            </div>
                        @elseif ($entry['state'] === 'expired')
                            <div class="mt-2.5 pt-2.5 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                @if ($entry['start_label'])
                                    <span>{{ __('Started: :date', ['date' => $entry['start_label']]) }}</span>
                                @endif
                                @if ($entry['end_label'])
                                    <span class="font-semibold text-danger-600 dark:text-danger-400">{{ __('Ended on :date', ['date' => $entry['end_label']]) }}</span>
                                @endif
                            </div>
                        @elseif ($entry['state'] === 'void')
                            <p class="mt-2.5 pt-2.5 border-t border-gray-200 dark:border-gray-700 text-xs text-danger-600 dark:text-danger-400">
                                {{ __('This item warranty has been voided.') }}
                            </p>
                        @elseif ($entry['state'] === 'pending_delivery')
                            <p class="mt-2.5 pt-2.5 border-t border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-400">
                                {{ __('Warranty countdown begins once the unit is picked up.') }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
