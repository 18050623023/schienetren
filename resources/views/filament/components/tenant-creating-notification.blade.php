@php
    use Filament\Notifications\Livewire\Notifications;
    use Filament\Support\Enums\IconSize;
    use Illuminate\View\ComponentAttributeBag;
@endphp

<div wire:loading.block wire:target="create,createAnother">
    <div
        @class([
            'fi-no',
            'fi-align-' . Notifications::$alignment->value,
            'fi-vertical-align-' . Notifications::$verticalAlignment->value,
        ])
        role="status"
        aria-live="polite"
    >
        <div class="fi-no-notification fi-status-info" style="visibility: visible;">
            {!! \Filament\Support\generate_loading_indicator_html(
                (new ComponentAttributeBag)->class(['fi-color', 'fi-color-info', 'fi-no-notification-icon']),
                IconSize::Large,
            )->toHtml() !!}

            <div class="fi-no-notification-main">
                <div class="fi-no-notification-text">
                    <h3 class="fi-no-notification-title">
                        {{ $title ?? __('Processing tenant creation...') }}
                    </h3>

                    <div class="fi-no-notification-body">
                        {{ $body ?? __('Database, migrations, and initial data are being prepared. Please wait a moment and do not close this page.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
