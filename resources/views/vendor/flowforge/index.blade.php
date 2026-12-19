@php use Filament\Support\Facades\FilamentAsset; @endphp
@props(['columns', 'config'])

<div
    class="w-full h-full flex flex-col relative"
    x-load
    x-load-src="{{ FilamentAsset::getAlpineComponentSrc('flowforge', package: 'relaticle/flowforge') }}"
    x-data="flowforge({
        state: {
            columns: @js($columns),
            titleField: '{{ $config['recordTitleAttribute'] }}',
            columnField: '{{ $config['columnIdentifierAttribute'] }}',
            cardLabel: '{{ $config['cardLabel'] }}',
            pluralCardLabel: '{{ $config['pluralCardLabel'] }}',
        }
    })"
>

    @unless($config['headerToolbar'] ?? false)
        @include('flowforge::components.filters')
    @endunless

    <!-- Board Content: horizontal scroll di layar sempit (< lg), wrap multi-baris di desktop -->
    <div class="flex-1 overflow-x-auto lg:overflow-x-hidden overflow-y-auto h-full">
        <div class="flex flex-row flex-nowrap lg:flex-wrap h-full gap-4 lg:gap-5 pb-4">
            @foreach($columns as $columnId => $column)
                <x-flowforge::column
                    :columnId="$columnId"
                    :column="$column"
                    :config="$config"
                    wire:key="column-{{ $columnId }}"
                />
            @endforeach
        </div>
    </div>

    <x-filament-actions::modals/>
</div>
