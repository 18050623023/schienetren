<x-filament-panels::page>
    {{-- Switcher tab & search terpadu: 1 baris lurus untuk judul, tab, dan search yang mengikuti tab aktif --}}
    <div
        x-data="{
            activeTab: @js($activeTab ?? 'board'),
            boardSearch: @js((string) ($this->tableSearch ?? '')),
            historySearch: '',
            get currentSearch() {
                return this.activeTab === 'board' ? this.boardSearch : this.historySearch;
            },
            set currentSearch(val) {
                if (this.activeTab === 'board') {
                    this.boardSearch = val;
                } else {
                    this.historySearch = val;
                }
            },
            syncSearch() {
                if (this.activeTab === 'board') {
                    $wire.set('tableSearch', this.boardSearch);
                } else {
                    $wire.dispatch('technician-history-search', { search: this.historySearch });
                }
            },
        }"
    >
        {{-- Satu baris compact: Judul + Tab (kiri) & Search kontekstual (kanan) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-900/10 dark:border-white/10 pb-2 mb-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-lg font-bold tracking-tight text-gray-950 dark:text-white">
                    {{ $this->getTitle() }}
                </h1>

                <x-filament::tabs :label="__('View Mode')">
                    <x-filament::tabs.item
                        x-on:click="activeTab = 'board'"
                        x-bind:class="{ 'fi-active': activeTab === 'board' }"
                        icon="heroicon-o-view-columns"
                    >
                        {{-- {{ __('Kanban') }} --}}
                        {{ __('Active Work (Kanban)') }}

                    </x-filament::tabs.item>

                    <x-filament::tabs.item
                        x-on:click="activeTab = 'history'"
                        x-bind:class="{ 'fi-active': activeTab === 'history' }"
                        icon="heroicon-o-archive-box"
                    >
                        {{-- {{ __('History') }} --}}
                        {{ __('Completed & Canceled History (Table)') }}

                    </x-filament::tabs.item>
                </x-filament::tabs>
            </div>

            {{-- Search tunggal yang targetnya mengikuti tab aktif (Kanban / History Table) --}}
            <div class="w-56 sm:w-64">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" inline-prefix>
                    <input
                        type="search"
                        x-model="currentSearch"
                        x-on:input.debounce.300ms="syncSearch()"
                        x-bind:placeholder="activeTab === 'board' ? @js(__('Search board...')) : @js(__('Search history...'))"
                        autocomplete="off"
                        class="fi-input fi-input-has-inline-prefix"
                    />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div x-show="activeTab === 'board'" class="min-h-[26rem]" style="height: calc(100dvh - 8.5rem);">
            {{ $this->board }}
        </div>

        <div x-show="activeTab === 'history'" x-cloak>
            @livewire(\App\Filament\Tenant\Widgets\CompletedRepairsTableWidget::class)
        </div>
    </div>
</x-filament-panels::page>
