@php
    $pwaBrandName = trim((string) settingTenant('brand_name', '')) ?: (tenancy()->tenant?->business_name ?? 'Schienetren');
@endphp

{{-- Tombol "Pasang Aplikasi" di topbar panel staff (otomatis tersembunyi bila sudah terpasang / standalone) --}}
<div
    x-data="{
        canInstall: false,
        isIosGuide: false,
        showIosModal: false,
        sync() {
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches
                || window.navigator.standalone === true;

            if (isStandalone) {
                this.canInstall = false;
                this.isIosGuide = false;
                this.showIosModal = false;
                return;
            }

            if (window.__tenantPwaPrompt) {
                this.canInstall = true;
                this.isIosGuide = false;
                return;
            }

            const ua = window.navigator.userAgent || '';
            const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
            const isSafari = /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua);

            this.isIosGuide = isIos && isSafari;
            this.canInstall = this.isIosGuide;
        },
        async install() {
            if (window.__tenantPwaPrompt) {
                const promptEvent = window.__tenantPwaPrompt;
                window.__tenantPwaPrompt = null;
                promptEvent.prompt();
                try {
                    await promptEvent.userChoice;
                } finally {
                    this.sync();
                }
                return;
            }

            if (this.isIosGuide) {
                this.showIosModal = true;
            }
        },
    }"
    x-init="sync()"
    @tenant-pwa-updated.window="sync()"
    x-show="canInstall"
    x-cloak
    class="flex items-center"
>
    <x-filament::button
        type="button"
        size="sm"
        color="gray"
        outlined
        icon="heroicon-o-device-phone-mobile"
        x-on:click="install()"
        :title="__('Install App to Home Screen')"
    >
        <span class="hidden sm:inline">{{ __('Install App') }}</span>
    </x-filament::button>

    {{-- Modal panduan 2 langkah khusus Safari iOS (karena Apple tidak menyediakan API prompt install 1-klik) --}}
    <template x-teleport="body">
        <div
            x-show="showIosModal"
            x-cloak
            x-on:keydown.escape.window="showIosModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pwa-ios-modal-title"
        >
            <div
                x-on:click.outside="showIosModal = false"
                class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="pwa-ios-modal-title" class="text-base font-bold text-gray-950 dark:text-white">
                            {{ __('Install :brand App', ['brand' => $pwaBrandName]) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Add a shortcut to your iPhone Home Screen for faster daily attendance.') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        x-on:click="showIosModal = false"
                        class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-gray-200"
                        aria-label="{{ __('Close') }}"
                    >
                        <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
                    </button>
                </div>

                <ol class="mt-4 space-y-3 text-sm text-gray-700 dark:text-gray-200">
                    <li class="flex items-start gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-500/15 text-xs font-bold text-primary-600 dark:text-primary-400">1</span>
                        <span>{{ __('Tap the Share button at the bottom of Safari.') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-500/15 text-xs font-bold text-primary-600 dark:text-primary-400">2</span>
                        <span>{{ __('Scroll down and tap "Add to Home Screen", then tap "Add".') }}</span>
                    </li>
                </ol>

                <div class="mt-5 flex justify-end">
                    <x-filament::button type="button" size="sm" x-on:click="showIosModal = false">
                        {{ __('Got it') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </template>
</div>
