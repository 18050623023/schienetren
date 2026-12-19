@php
    $counts = $this->getDeviceCounts();
@endphp

<x-filament-widgets::widget class="fi-wi-table space-y-4">
    {{-- Highlight tab aktif secara optimistic di client-side (0ms) sembari Livewire memfilter data tabel --}}
    <div class="flex items-center gap-2" x-data="{ activeStatus: @js($statusTab) }">
        <x-filament::tabs :label="__('History Status Filter')">
            <x-filament::tabs.item
                x-on:click="activeStatus = 'all'; $wire.set('statusTab', 'all')"
                x-bind:class="{ 'fi-active': activeStatus === 'all' }"
                :badge="$counts['all']"
            >
                {{ __('All History') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                x-on:click="activeStatus = 'done'; $wire.set('statusTab', 'done')"
                x-bind:class="{ 'fi-active': activeStatus === 'done' }"
                :badge="$counts['done']"
                badge-color="success"
            >
                {{ __('Done') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                x-on:click="activeStatus = 'not_possible'; $wire.set('statusTab', 'not_possible')"
                x-bind:class="{ 'fi-active': activeStatus === 'not_possible' }"
                :badge="$counts['not_possible']"
                badge-color="danger"
            >
                {{ __('Not Possible') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                x-on:click="activeStatus = 'cancel'; $wire.set('statusTab', 'cancel')"
                x-bind:class="{ 'fi-active': activeStatus === 'cancel' }"
                :badge="$counts['cancel']"
                badge-color="danger"
            >
                {{ __('Canceled') }}
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    {{-- Sembunyikan toolbar search bawaan tabel karena search sudah menyatu di bar atas TechnicianBoard --}}
    <style>
        .technician-history-table .fi-ta-header-toolbar {
            display: none;
        }
    </style>

    <div class="technician-history-table" wire:loading.class="opacity-60 transition-opacity" wire:target="statusTab,syncHistorySearch">
        {{ $this->table }}
    </div>
</x-filament-widgets::widget>
