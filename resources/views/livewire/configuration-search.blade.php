<div @class(['fi-global-search-ctn' => $this->isAvailable, 'hidden' => ! $this->isAvailable])>
@if ($this->isAvailable)
    <div
        x-data="{ open: false }"
        x-on:keydown.window.ctrl.k.prevent="$refs.input.focus(); open = true"
        x-on:keydown.window.meta.k.prevent="$refs.input.focus(); open = true"
        x-on:click.outside="open = false"
        class="fi-global-search"
    >
        <div class="fi-global-search-field">
            <label for="configuration-search-input" class="fi-sr-only">{{ __('Search configuration') }}</label>

            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" inline-prefix wire:target="query">
                <input
                    id="configuration-search-input"
                    x-ref="input"
                    x-on:focus="open = true"
                    x-on:input="open = true"
                    x-on:keydown.escape="$wire.set('query', ''); open = false"
                    autocomplete="off"
                    maxlength="100"
                    placeholder="{{ __('Search settings or fields...') }}"
                    type="search"
                    wire:model.live.debounce.250ms="query"
                    class="fi-input fi-input-has-inline-prefix"
                />
            </x-filament::input.wrapper>
        </div>

        @if (filled($query))
            <div x-show="open" x-cloak class="fi-global-search-results-ctn">
                @if ($this->results === [])
                    <p class="fi-global-search-no-results-message">{{ __('No configuration or field found.') }}</p>
                @else
                    <ul class="fi-global-search-results">
                        <li class="fi-global-search-result-group">
                            <h3 class="fi-global-search-result-group-header">{{ __('Configuration') }}</h3>

                            <ul class="fi-global-search-result-group-results">
                                @foreach ($this->results as $result)
                                    <li class="fi-global-search-result">
                                        <a href="{{ $result['url'] }}" class="fi-global-search-result-link">
                                            <h4 class="fi-global-search-result-heading">{{ $result['label'] }}</h4>
                                            <dl class="fi-global-search-result-details">
                                                <div class="fi-global-search-result-detail">
                                                    <dd class="fi-global-search-result-detail-value">{{ $result['description'] }}</dd>
                                                </div>
                                            </dl>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    </ul>
                @endif
            </div>
        @endif
    </div>
@endif
</div>
