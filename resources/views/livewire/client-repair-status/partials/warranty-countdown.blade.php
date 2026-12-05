@php
    $repair = isset($getRecord) ? $getRecord() : $repair;
    $repair->loadMissing([
        'repairDevices.brand',
        'repairDevices.repairItems.productVariant.product',
        'repairDevices.repairItems.repairItemWarranties.repairWarrantyClaims',
    ]);

    $locale = app()->getLocale();
    $isCanceledOrImpossible = in_array($repair->status, [
        \App\Enums\RepairStatus::Cancel,
        \App\Enums\RepairStatus::NotPossible,
    ], true);

    $unitMap = [
        'day' => 'Day',
        'week' => 'Week',
        'month' => 'Month',
        'year' => 'Year',
    ];

    $deviceGroups = [];
    $now = now();

    foreach ($repair->repairDevices as $index => $device) {
        $deviceLabel = trim(($device->brand?->name ?? '') . ' ' . ($device->model ?? ''))
            ?: __('Device :number', ['number' => $index + 1]);
        $entries = [];

        foreach ($device->repairItems as $item) {
            $product = $item->productVariant?->product;
            $variant = $item->productVariant;
            $itemTitle = trim((string) ($product?->name ?? $variant?->name ?? __('Item')));
            $variantLabel = ($variant?->name && $variant->name !== $product?->name) ? $variant->name : null;

            if ($item->repairItemWarranties->isNotEmpty()) {
                foreach ($item->repairItemWarranties as $warranty) {
                    $startAt = $warranty->start_date ? \Carbon\Carbon::parse($warranty->start_date)->startOfDay() : null;
                    $endAt = $warranty->end_date ? \Carbon\Carbon::parse($warranty->end_date)->endOfDay() : null;
                    $hasActiveClaim = $warranty->repairWarrantyClaims
                        ->whereIn('status', ['pending', 'in_progress'])
                        ->isNotEmpty();

                    $unitKey = $unitMap[strtolower((string) ($warranty->duration_unit ?? ''))] ?? null;
                    $durationLabel = ($warranty->duration_value && $unitKey)
                        ? __(':value :unit Warranty', ['value' => $warranty->duration_value, 'unit' => __($unitKey)])
                        : null;

                    if ($warranty->status === 'void') {
                        $state = 'void';
                    } elseif ($warranty->status === 'expired' || ($endAt && $endAt->lte($now))) {
                        $state = 'expired';
                    } elseif ($endAt && $endAt->gt($now)) {
                        $remainingSeconds = max(0, (int) $now->diffInSeconds($endAt, false));
                        $state = $remainingSeconds <= (7 * 86400) ? 'expiring_soon' : 'active';
                    } else {
                        $state = 'expired';
                    }

                    $remainingSeconds = ($endAt && $endAt->gt($now)) ? max(0, (int) $now->diffInSeconds($endAt, false)) : 0;
                    $totalSeconds = ($startAt && $endAt && $endAt->gt($startAt)) ? max(1, (int) $startAt->diffInSeconds($endAt)) : 0;
                    $remainingPct = $totalSeconds > 0
                        ? max(0, min(100, (int) round(($remainingSeconds / $totalSeconds) * 100)))
                        : 0;

                    $entries[] = [
                        'state' => $state,
                        'item_title' => $itemTitle,
                        'variant_label' => $variantLabel,
                        'duration_label' => $durationLabel,
                        'start_label' => $startAt ? $startAt->copy()->locale($locale)->translatedFormat('d M Y') : null,
                        'end_label' => $endAt ? $endAt->copy()->locale($locale)->translatedFormat('d M Y') : null,
                        'end_timestamp_ms' => $endAt ? $endAt->getTimestampMs() : 0,
                        'remaining_seconds' => $remainingSeconds,
                        'remaining_pct' => $remainingPct,
                        'has_active_claim' => $hasActiveClaim,
                    ];
                }
            } elseif (! $isCanceledOrImpossible && ((int) ($product?->warranty_value ?? 0)) > 0) {
                $unitKey = $unitMap[strtolower((string) ($product->warranty_unit ?? ''))] ?? null;
                $durationLabel = $unitKey
                    ? __(':value :unit Warranty', ['value' => $product->warranty_value, 'unit' => __($unitKey)])
                    : __('Warranty :value', ['value' => $product->warranty_value]);

                $entries[] = [
                    'state' => 'pending_delivery',
                    'item_title' => $itemTitle,
                    'variant_label' => $variantLabel,
                    'duration_label' => $durationLabel,
                    'start_label' => null,
                    'end_label' => null,
                    'end_timestamp_ms' => 0,
                    'remaining_seconds' => 0,
                    'remaining_pct' => 100,
                    'has_active_claim' => false,
                ];
            }
        }

        if ($entries !== []) {
            $deviceGroups[] = [
                'device_label' => $deviceLabel,
                'serial_number' => $device->serial_number,
                'entries' => $entries,
            ];
        }
    }

    $showDeviceHeaders = count($deviceGroups) > 1;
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
                        $isRunning = in_array($entry['state'], ['active', 'expiring_soon'], true);
                        $initSecs = $entry['remaining_seconds'];
                        $initDays = intdiv($initSecs, 86400);
                        $initHours = intdiv($initSecs % 86400, 3600);
                        $initMinutes = intdiv($initSecs % 3600, 60);
                        $initSeconds = $initSecs % 60;
                    @endphp

                    <div
                        @if ($isRunning)
                            x-data="{
                                endMs: {{ $entry['end_timestamp_ms'] }},
                                expired: false,
                                days: {{ $initDays }},
                                hours: '{{ str_pad((string) $initHours, 2, '0', STR_PAD_LEFT) }}',
                                minutes: '{{ str_pad((string) $initMinutes, 2, '0', STR_PAD_LEFT) }}',
                                seconds: '{{ str_pad((string) $initSeconds, 2, '0', STR_PAD_LEFT) }}',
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
                                    <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2 py-2 text-center shadow-2xs">
                                        <div class="text-lg sm:text-xl font-extrabold tabular-nums {{ $entry['state'] === 'expiring_soon' ? 'text-warning-600 dark:text-warning-400' : 'text-primary-600 dark:text-primary-400' }}" x-text="days">{{ $initDays }}</div>
                                        <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ __('Days') }}</div>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2 py-2 text-center shadow-2xs">
                                        <div class="text-lg sm:text-xl font-extrabold tabular-nums {{ $entry['state'] === 'expiring_soon' ? 'text-warning-600 dark:text-warning-400' : 'text-primary-600 dark:text-primary-400' }}" x-text="hours">{{ str_pad((string) $initHours, 2, '0', STR_PAD_LEFT) }}</div>
                                        <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ __('Hours') }}</div>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2 py-2 text-center shadow-2xs">
                                        <div class="text-lg sm:text-xl font-extrabold tabular-nums {{ $entry['state'] === 'expiring_soon' ? 'text-warning-600 dark:text-warning-400' : 'text-primary-600 dark:text-primary-400' }}" x-text="minutes">{{ str_pad((string) $initMinutes, 2, '0', STR_PAD_LEFT) }}</div>
                                        <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ __('Minutes') }}</div>
                                    </div>
                                    <div class="rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 px-2 py-2 text-center shadow-2xs">
                                        <div class="text-lg sm:text-xl font-extrabold tabular-nums {{ $entry['state'] === 'expiring_soon' ? 'text-warning-600 dark:text-warning-400' : 'text-primary-600 dark:text-primary-400' }}" x-text="seconds">{{ str_pad((string) $initSeconds, 2, '0', STR_PAD_LEFT) }}</div>
                                        <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ __('Seconds') }}</div>
                                    </div>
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
