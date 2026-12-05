@php
    $scannerI18n = [
        'defaultTitle' => __('Scan QR / Barcode'),
        'continuousTitle' => __('Scan QR / Barcode (Continuous)'),
        'cameraElementMissing' => __('Camera element not found.'),
        'libraryNotLoaded' => __('Scanner library (html5-qrcode) is not loaded yet. Please refresh the page.'),
        'libraryMissing' => __('Scanner library (html5-qrcode) is not loaded yet.'),
        'httpsRequired' => __('Camera access requires an HTTPS connection. You can still use the "Scan from Image" button below.'),
        'browserUnsupported' => __('Your browser does not support camera access. Use the "Scan from Image" button below.'),
        'readingImage' => __('Reading image...'),
        'notFoundInImage' => __('No QR / Barcode found in this image. Make sure the image is clear and not blurry.'),
        'addedPrefix' => __('Added'),
        'alreadyInListPrefix' => __('Already in list'),
        'permissionDenied' => __('Camera permission was denied by the browser. Allow camera access in browser settings or use "Scan from Image".'),
        'cameraNotFound' => __('No camera found on this device. Use the "Scan from Image" button.'),
        'cameraInUse' => __('Camera is currently in use by another application. Close that app and try again.'),
        'cameraFailed' => __('Failed to open camera. Make sure camera permission is enabled or use the "Scan from Image" button.'),
    ];
@endphp
<div
    x-data="qrScannerModal()"
    data-i18n="{{ e(json_encode($scannerI18n)) }}"
    x-show="isOpen"
    x-cloak
    x-on:keydown.escape.window="if (isOpen) close()"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    style="display: none;"
    role="dialog"
    aria-modal="true"
    :aria-label="title"
>
    {{-- Backdrop --}}
    <div
        x-show="isOpen"
        x-transition.opacity
        @click="close()"
        class="fixed inset-0 bg-gray-950/60 backdrop-blur-xs"
    ></div>

    {{-- Modal Panel --}}
    <div
        x-show="isOpen"
        x-transition
        @click.stop
        class="relative z-10 w-full max-w-md overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5 dark:border-white/10">
            <div class="flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-qr-code" class="h-5 w-5 text-primary-500" />
                <h3 class="text-base font-semibold text-gray-950 dark:text-white" x-text="title"></h3>
            </div>
            <button
                type="button"
                @click="close()"
                class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-gray-200"
                title="{{ __('Close') }}"
            >
                <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
            </button>
        </div>

        {{-- Body --}}
        <div class="space-y-3 p-5">
            {{-- Camera Selector (Desktop) --}}
            <div x-show="!isMobile && availableCameras.length > 1" class="flex items-center gap-2">
                <select
                    x-model="selectedCameraId"
                    @change="changeCamera($event.target.value)"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-900 shadow-xs focus:border-primary-500 focus:ring-primary-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                >
                    <template x-for="(camera, index) in availableCameras" :key="camera.id">
                        <option :value="camera.id" x-text="camera.label || `${@js(__('Camera'))} ${index + 1}`"></option>
                    </template>
                </select>
            </div>

            {{-- Scanner Viewport --}}
            <div class="relative overflow-hidden rounded-lg bg-gray-950">
                <div id="qr-scanner-reader" class="w-full min-h-[240px]"></div>

                {{-- Loading Overlay --}}
                <div
                    x-show="isStarting"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-gray-950/80 text-sm text-white"
                >
                    <x-filament::loading-indicator class="h-6 w-6 text-primary-400" />
                    <span>{{ __('Opening camera...') }}</span>
                </div>

                {{-- Flip Camera Button (Mobile, when >1 camera) --}}
                <button
                    type="button"
                    x-show="isMobile && isScanning && availableCameras.length > 1"
                    @click="flipCamera()"
                    class="absolute bottom-3 right-3 z-20 flex h-10 w-10 items-center justify-center rounded-full bg-gray-900/75 text-white shadow hover:bg-gray-900"
                    title="{{ __('Switch Camera') }}"
                >
                    <x-filament::icon icon="heroicon-o-arrow-path" class="h-5 w-5" />
                </button>
            </div>

            {{-- Status / Continuous Scan Feedback --}}
            <div
                x-show="statusMessage"
                class="rounded-lg bg-success-50 px-3 py-2 text-xs font-medium text-success-700 ring-1 ring-success-200 dark:bg-success-500/10 dark:text-success-400 dark:ring-success-500/20"
                x-text="statusMessage"
            ></div>

            {{-- Error Alert --}}
            <div
                x-show="errorMessage"
                class="rounded-lg bg-danger-50 px-3 py-2.5 text-xs text-danger-700 ring-1 ring-danger-200 dark:bg-danger-500/10 dark:text-danger-400 dark:ring-danger-500/20"
                x-text="errorMessage"
            ></div>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                {!! __('Point your camera at a <strong>QR Code</strong> or <strong>Barcode</strong> on the packaging/voucher.') !!}
            </p>
        </div>

        {{-- Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3 dark:border-white/10 dark:bg-white/5">
            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-xs ring-1 ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-gray-700">
                <x-filament::icon icon="heroicon-o-photo" class="h-4 w-4" />
                <span>{{ __('Scan from Image') }}</span>
                <input
                    type="file"
                    accept="image/*"
                    class="hidden"
                    @change="scanImageFile($event)"
                />
            </label>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-show="errorMessage"
                    @click="startCamera()"
                    class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-medium text-white shadow-xs hover:bg-primary-500"
                >
                    {{ __('Try Again') }}
                </button>
                <button
                    type="button"
                    @click="close()"
                    class="rounded-lg bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 shadow-xs ring-1 ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-gray-700"
                    x-text="mode === 'continuous' ? @js(__('Done')) : @js(__('Close'))"
                ></button>
            </div>
        </div>
    </div>
</div>
