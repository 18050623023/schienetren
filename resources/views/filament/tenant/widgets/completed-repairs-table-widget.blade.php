<x-filament-widgets::widget class="fi-wi-table space-y-4">
    <div class="flex items-center gap-2">
        <x-filament::tabs :label="__('History Status Filter')">
            <x-filament::tabs.item
                :active="$statusTab === 'all'"
                wire:click="$set('statusTab', 'all')"
                :badge="$this->getDeviceCount('all')"
            >
                {{ __('All History') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusTab === 'done'"
                wire:click="$set('statusTab', 'done')"
                :badge="$this->getDeviceCount('done')"
                badge-color="success"
            >
                {{ __('Done') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusTab === 'not_possible'"
                wire:click="$set('statusTab', 'not_possible')"
                :badge="$this->getDeviceCount('not_possible')"
                badge-color="danger"
            >
                {{ __('Not Possible') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusTab === 'cancel'"
                wire:click="$set('statusTab', 'cancel')"
                :badge="$this->getDeviceCount('cancel')"
                badge-color="danger"
            >
                {{ __('Canceled') }}
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    {{ $this->table }}
</x-filament-widgets::widget>
