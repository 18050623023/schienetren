(function () {
    const registerQrScannerModal = () => {
        if (!window.Alpine || window.__qrScannerModalRegistered) {
            return;
        }
        window.__qrScannerModalRegistered = true;

        window.Alpine.data('qrScannerModal', () => ({
            isOpen: false,
            title: 'Scan QR / Barcode',
            wireId: null,
            statePath: null,
            inputId: null,
            mode: 'single',
            live: false,

            isMobile: /iPhone|iPad|iPod|Android/i.test(navigator.userAgent),
            isStarting: false,
            isScanning: false,
            isProcessing: false,
            errorMessage: null,
            statusMessage: null,
            lastScanned: null,
            scannedCount: 0,
            lastCode: null,
            lastScannedAt: 0,

            availableCameras: [],
            selectedCameraId: '',
            scanner: null,
            i18n: {
                defaultTitle: 'Scan QR / Barcode',
                continuousTitle: 'Scan QR / Barcode (Continuous)',
                cameraElementMissing: 'Camera element not found.',
                libraryNotLoaded: 'Scanner library (html5-qrcode) is not loaded yet. Please refresh the page.',
                libraryMissing: 'Scanner library (html5-qrcode) is not loaded yet.',
                httpsRequired: 'Camera access requires an HTTPS connection. You can still use the "Scan from Image" button below.',
                browserUnsupported: 'Your browser does not support camera access. Use the "Scan from Image" button below.',
                readingImage: 'Reading image...',
                notFoundInImage: 'No QR / Barcode found in this image. Make sure the image is clear and not blurry.',
                addedPrefix: 'Added',
                alreadyInListPrefix: 'Already in list',
                permissionDenied: 'Camera permission was denied by the browser. Allow camera access in browser settings or use "Scan from Image".',
                cameraNotFound: 'No camera found on this device. Use the "Scan from Image" button.',
                cameraInUse: 'Camera is currently in use by another application. Close that app and try again.',
                cameraFailed: 'Failed to open camera. Make sure camera permission is enabled or use the "Scan from Image" button.',
            },

            init() {
                if (this.$el?.dataset?.i18n) {
                    try {
                        this.i18n = { ...this.i18n, ...JSON.parse(this.$el.dataset.i18n) };
                    } catch (_) {}
                }
                this.title = this.i18n.defaultTitle;
                this._openHandler = (event) => this.open(event.detail || {});
                window.addEventListener('open-qr-scanner', this._openHandler);
            },

            destroy() {
                if (this._openHandler) {
                    window.removeEventListener('open-qr-scanner', this._openHandler);
                }
                this.stopScanner();
            },

            async open(detail) {
                if (this.isOpen) {
                    await this.stopScanner();
                }

                this.wireId = detail.wireId || null;
                this.statePath = detail.statePath || null;
                this.inputId = detail.inputId || null;
                this.mode = detail.mode === 'continuous' ? 'continuous' : 'single';
                this.live = Boolean(detail.live);
                this.title = detail.title || (this.mode === 'continuous' ? this.i18n.continuousTitle : this.i18n.defaultTitle);

                this.errorMessage = null;
                this.statusMessage = null;
                this.lastScanned = null;
                this.scannedCount = 0;
                this.lastCode = null;
                this.lastScannedAt = 0;
                this.isProcessing = false;
                this.isOpen = true;

                await this.$nextTick();
                await this.startCamera();
            },

            async close() {
                this.isOpen = false;
                await this.stopScanner();
                this.errorMessage = null;
                this.statusMessage = null;
                this.isProcessing = false;
            },

            getSupportedFormats() {
                const F = window.Html5QrcodeSupportedFormats;
                if (!F) return undefined;

                return [
                    F.QR_CODE,
                    F.CODE_128,
                    F.CODE_39,
                    F.EAN_13,
                    F.EAN_8,
                    F.UPC_A,
                    F.UPC_E,
                    F.ITF,
                    F.CODABAR,
                ].filter((v) => v !== undefined);
            },

            createScannerInstance() {
                const readerEl = document.getElementById('qr-scanner-reader');
                if (!readerEl) {
                    throw new Error(this.i18n.cameraElementMissing);
                }

                const formatsToSupport = this.getSupportedFormats();
                const config = { verbose: false };
                if (formatsToSupport && formatsToSupport.length > 0) {
                    config.formatsToSupport = formatsToSupport;
                }

                return new window.Html5Qrcode('qr-scanner-reader', config);
            },

            getScanConfig() {
                return {
                    fps: 10,
                    qrbox: (viewfinderWidth, viewfinderHeight) => {
                        const width = Math.max(180, Math.min(300, Math.floor(viewfinderWidth * 0.82)));
                        const height = Math.max(120, Math.min(200, Math.floor(viewfinderHeight * 0.62)));
                        return { width, height };
                    },
                    aspectRatio: 1.5,
                };
            },

            pickDefaultCameraId(cameras) {
                if (!cameras || cameras.length === 0) return '';

                if (this.isMobile) {
                    const backCam = cameras.find((cam) => {
                        const label = (cam.label || '').toLowerCase();
                        return label.includes('back') || label.includes('rear') || label.includes('environment');
                    });
                    if (backCam) return backCam.id;
                    return cameras[cameras.length - 1].id;
                }

                return cameras[0].id;
            },

            async startCamera(cameraId = null) {
                if (!window.Html5Qrcode) {
                    this.errorMessage = this.i18n.libraryNotLoaded;
                    return;
                }

                const isLocalhost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
                if (!window.isSecureContext && !isLocalhost) {
                    this.errorMessage = this.i18n.httpsRequired;
                    return;
                }

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.errorMessage = this.i18n.browserUnsupported;
                    return;
                }

                this.isStarting = true;
                this.errorMessage = null;

                try {
                    await this.stopScanner();

                    if (this.availableCameras.length === 0) {
                        try {
                            const devices = await window.Html5Qrcode.getCameras();
                            this.availableCameras = Array.isArray(devices) ? devices : [];
                        } catch (_) {
                            this.availableCameras = [];
                        }
                    }

                    let targetCamera = cameraId || this.selectedCameraId;
                    if (!targetCamera && this.availableCameras.length > 0) {
                        targetCamera = this.pickDefaultCameraId(this.availableCameras);
                    }
                    if (targetCamera) {
                        this.selectedCameraId = targetCamera;
                    }

                    const cameraConstraint = targetCamera
                        ? { deviceId: { exact: targetCamera } }
                        : { facingMode: this.isMobile ? 'environment' : 'user' };

                    this.scanner = this.createScannerInstance();
                    await this.scanner.start(
                        cameraConstraint,
                        this.getScanConfig(),
                        (decodedText) => this.handleDecoded(decodedText),
                        () => {}
                    );

                    this.isScanning = true;

                    // Re-fetch camera list after permission is granted so labels appear on desktop/mobile
                    if (this.availableCameras.length === 0 || this.availableCameras.every((c) => !c.label)) {
                        try {
                            const devices = await window.Html5Qrcode.getCameras();
                            if (Array.isArray(devices) && devices.length > 0) {
                                this.availableCameras = devices;
                                if (!this.selectedCameraId) {
                                    this.selectedCameraId = this.pickDefaultCameraId(devices);
                                }
                            }
                        } catch (_) {}
                    }
                } catch (err) {
                    this.isScanning = false;
                    this.errorMessage = this.formatCameraError(err);
                } finally {
                    this.isStarting = false;
                }
            },

            async changeCamera(cameraId) {
                if (!cameraId) return;
                this.selectedCameraId = cameraId;
                await this.startCamera(cameraId);
            },

            async flipCamera() {
                if (this.availableCameras.length < 2) return;
                const currentIdx = this.availableCameras.findIndex((c) => c.id === this.selectedCameraId);
                const nextIdx = (currentIdx + 1) % this.availableCameras.length;
                const nextCam = this.availableCameras[nextIdx];
                if (nextCam) {
                    await this.changeCamera(nextCam.id);
                }
            },

            async scanImageFile(event) {
                const file = event.target?.files?.[0];
                if (event.target) {
                    event.target.value = '';
                }
                if (!file) return;

                if (!window.Html5Qrcode) {
                    this.errorMessage = this.i18n.libraryMissing;
                    return;
                }

                this.errorMessage = null;
                this.statusMessage = this.i18n.readingImage;

                try {
                    await this.stopScanner();
                    this.scanner = this.createScannerInstance();
                    const decodedText = await this.scanner.scanFile(file, false);
                    this.statusMessage = null;
                    await this.handleDecoded(decodedText);
                } catch (_) {
                    this.statusMessage = null;
                    this.errorMessage = this.i18n.notFoundInImage;
                }
            },

            async stopScanner() {
                if (!this.scanner) {
                    this.isScanning = false;
                    return;
                }

                const instance = this.scanner;
                this.scanner = null;
                this.isScanning = false;

                try {
                    if (instance.isScanning) {
                        await instance.stop();
                    }
                } catch (_) {}

                try {
                    await instance.clear();
                } catch (_) {}
            },

            async handleDecoded(rawText) {
                const value = String(rawText || '').trim();
                if (!value) return;

                const now = Date.now();
                if (this.mode === 'single') {
                    if (this.isProcessing) return;
                    this.isProcessing = true;

                    this.playBeep();
                    this.applyValueToTarget(value);
                    await this.close();
                    return;
                }

                // Continuous mode (e.g., TagsInput for multiple serial numbers)
                if (this.lastCode === value && now - this.lastScannedAt < 1200) {
                    return;
                }
                this.lastCode = value;
                this.lastScannedAt = now;

                const added = this.applyValueToTarget(value);
                this.playBeep();
                this.lastScanned = value;
                if (added) {
                    this.scannedCount += 1;
                    this.statusMessage = `${this.i18n.addedPrefix} (${this.scannedCount}): ${value}`;
                } else {
                    this.statusMessage = `${this.i18n.alreadyInListPrefix}: ${value}`;
                }
            },

            applyValueToTarget(value) {
                const wire = this.wireId && window.Livewire ? window.Livewire.find(this.wireId) : null;

                if (this.mode === 'continuous') {
                    if (wire && this.statePath) {
                        const existing = wire.get(this.statePath);
                        const list = Array.isArray(existing) ? [...existing] : [];
                        if (list.includes(value)) {
                            return false;
                        }
                        list.push(value);
                        wire.set(this.statePath, list, this.live);
                        return true;
                    }
                    return false;
                }

                // Single mode: update Livewire state + sync DOM input immediately
                if (wire && this.statePath) {
                    wire.set(this.statePath, value, this.live);
                }

                if (this.inputId) {
                    const inputEl = document.getElementById(this.inputId);
                    if (inputEl && 'value' in inputEl) {
                        inputEl.value = value;
                        inputEl.dispatchEvent(new Event('input', { bubbles: true }));
                        inputEl.dispatchEvent(new Event('change', { bubbles: true }));
                        inputEl.focus();
                    }
                }

                return true;
            },

            formatCameraError(err) {
                const msg = String(err?.message || err || '');
                const name = String(err?.name || '');

                if (name === 'NotAllowedError' || msg.includes('NotAllowedError') || msg.includes('Permission')) {
                    return this.i18n.permissionDenied;
                }
                if (name === 'NotFoundError' || msg.includes('NotFoundError') || msg.includes('Requested device not found')) {
                    return this.i18n.cameraNotFound;
                }
                if (name === 'NotReadableError' || msg.includes('NotReadableError')) {
                    return this.i18n.cameraInUse;
                }

                return this.i18n.cameraFailed;
            },

            playBeep() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = 1100;
                    gain.gain.value = 0.08;
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.08);
                    setTimeout(() => ctx.close().catch(() => {}), 150);
                } catch (_) {}
            },
        }));
    };

    if (window.Alpine) {
        registerQrScannerModal();
    } else {
        document.addEventListener('alpine:init', registerQrScannerModal);
    }
})();
