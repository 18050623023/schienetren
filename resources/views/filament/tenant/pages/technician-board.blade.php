<x-filament-panels::page>
    <div class="border-b border-gray-200 dark:border-gray-800 pb-2 mb-4">
        <x-filament::tabs :label="__('View Mode')">
            <x-filament::tabs.item
                :active="$activeTab === 'board'"
                wire:click="$set('activeTab', 'board')"
                icon="heroicon-o-view-columns"
            >
                {{ __('Active Work Board (Kanban)') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$activeTab === 'history'"
                wire:click="$set('activeTab', 'history')"
                icon="heroicon-o-archive-box"
            >
                {{ __('Completed & Canceled History (Table)') }}
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    <div x-show="$wire.activeTab === 'board'" class="min-h-[26rem] h-[calc(100dvh-14rem)]">
        {{ $this->board }}
    </div>

    <div x-show="$wire.activeTab === 'history'" x-cloak>
        @livewire(\App\Filament\Tenant\Widgets\CompletedRepairsTableWidget::class)
    </div>
</x-filament-panels::page>
