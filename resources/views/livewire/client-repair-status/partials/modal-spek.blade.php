@php
    $isSingle = $repair->repairDevices->count() === 1;
@endphp

<div>
    <div @class([
        'grid grid-cols-1 gap-4',
        'md:grid-cols-2' => ! $isSingle,
    ])>
        @foreach($repair->repairDevices as $device)
            <div @class([
                'bg-gray-50 dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700' => ! $isSingle,
            ])>
                @if(! $isSingle)
                    <h4 class="font-bold text-primary-600 dark:text-primary-400 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">
                        {{ __('Device :number', ['number' => $loop->iteration]) }}
                    </h4>
                @endif
                
                <div @class([
                    'grid grid-cols-1 sm:grid-cols-2 gap-4' => $isSingle,
                    'space-y-3' => ! $isSingle,
                ])>
                    <div>
                        <span class="block text-xs font-semibold text-gray-400 uppercase">{{ __('Brand & Model') }}</span>
                        <span class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ $device->brand?->name }} {{ $device->model }}</span>
                    </div>
                    
                    <div>
                        <span class="block text-xs font-semibold text-gray-400 uppercase">{{ __('Serial Number') }}</span>
                        <span class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ $device->serial_number ?: '-' }}</span>
                    </div>
                    
                    <div @class(['sm:col-span-2' => $isSingle])>
                        <span class="block text-xs font-semibold text-gray-400 uppercase">{{ __('Accessories') }}</span>
                        <span class="block text-sm font-medium text-gray-900 dark:text-gray-100">{{ $device->accessories ?: '-' }}</span>
                    </div>
                    
                    @if(is_array($device->checklist) && count($device->checklist) > 0)
                        <div @class(['sm:col-span-2' => $isSingle])>
                            <span class="block text-xs font-semibold text-gray-400 uppercase mb-1.5">{{ __('Physical / Functional Condition Checklist') }}</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($device->checklist as $key => $val)
                                    @if(is_array($val))
                                        @php
                                            $itemName = trim((string) ($val['name'] ?? ''));
                                            $itemStatus = $val['status'] ?? null;
                                            $itemNote = trim((string) ($val['note'] ?? ''));
                                            $statusLabel = match ($itemStatus) {
                                                'normal' => __('Normal'),
                                                'damaged' => __('Damaged'),
                                                'missing' => __('Missing'),
                                                default => is_string($itemStatus) && $itemStatus !== '' ? $itemStatus : null,
                                            };
                                            $badgeClass = match ($itemStatus) {
                                                'normal' => 'bg-success-100 text-success-700 dark:bg-success-900/30 dark:text-success-400',
                                                'damaged' => 'bg-danger-100 text-danger-700 dark:bg-danger-900/30 dark:text-danger-400',
                                                'missing' => 'bg-warning-100 text-warning-700 dark:bg-warning-900/30 dark:text-warning-400',
                                                default => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                            };
                                        @endphp
                                        @if($itemName !== '' || $statusLabel !== null || $itemNote !== '')
                                            <span class="px-2 py-0.5 rounded text-xs {{ $badgeClass }}">
                                                {{ $itemName }}@if($statusLabel): {{ $statusLabel }}@endif@if($itemNote !== '') ({{ $itemNote }})@endif
                                            </span>
                                        @endif
                                    @elseif($val)
                                        <span class="px-2 py-0.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded text-xs">
                                            {{ is_string($key) ? $key : (string) $val }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
