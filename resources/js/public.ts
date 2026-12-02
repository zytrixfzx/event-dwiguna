import Alpine from 'alpinejs';
import type { IScannerControls } from '@zxing/browser';

type ScannerResponse = {
    ok: boolean;
    message: string;
    participant?: string;
    event?: string;
    time?: string;
    photo?: string;
    photo_label?: string;
};

declare global {
    interface Window {
        Alpine: typeof Alpine;
    }
}

const prefersReducedMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)',
).matches;

function setupScrollReveal(): void {
    const elements = document.querySelectorAll<HTMLElement>('.reveal');

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -6% 0px' },
    );

    elements.forEach((element) => observer.observe(element));
}

function setupScrollProgress(): void {
    const bar = document.getElementById('scroll-progress');

    if (!bar) {
        return;
    }

    const update = (): void => {
        const scrollable =
            document.documentElement.scrollHeight - window.innerHeight;
        const percentage =
            scrollable > 0 ? (window.scrollY / scrollable) * 100 : 0;
        bar.style.width = `${Math.min(100, Math.max(0, percentage))}%`;
    };

    update();
    window.addEventListener('scroll', update, { passive: true });
}

Alpine.data('statCounter', (target: number) => ({
    display: prefersReducedMotion ? target : 0,
    started: false,
    init(this: { display: number; started: boolean; $el: HTMLElement }) {
        if (
            prefersReducedMotion ||
            typeof requestAnimationFrame === 'undefined'
        ) {
            this.display = target;
            return;
        }
        const run = (): void => {
            if (this.started) return;
            this.started = true;
            const duration = 1100;
            let startedAt: number | null = null;
            const animate = (timestamp: number): void => {
                startedAt ??= timestamp;
                const progress = Math.min(
                    (timestamp - startedAt) / duration,
                    1,
                );
                const eased = 1 - Math.pow(1 - progress, 4);
                this.display = Math.round(target * eased);
                if (progress < 1) requestAnimationFrame(animate);
            };
            requestAnimationFrame(animate);
        };
        if (!('IntersectionObserver' in window)) {
            run();
            return;
        }
        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    run();
                    observer.disconnect();
                }
            },
            { threshold: 0.4 },
        );
        observer.observe(this.$el);
    },
}));

Alpine.data('ticketScanner', () => ({
    payload: '',
    mode: 'check_in' as 'check_in' | 'check_out',
    result: null as ScannerResponse | null,
    error: '',
    busy: false,
    camera: false,
    cameraSession: 0,
    cameraReadTimeout: null as number | null,
    lastScannedPayload: '',
    scanUrl: '',
    scannerControls: null as IScannerControls | null,

    init() {
        const scanUrl =
            document.getElementById('ticket-scanner')?.dataset.scanUrl;

        if (!scanUrl) {
            this.error =
                'Alamat pemindaian tidak tersedia. Muat ulang halaman.';
            return;
        }

        this.scanUrl = scanUrl;
        void this.startCamera();
    },

    destroy() {
        this.stopCamera();
    },

    async submit() {
        if (this.busy || !this.payload.trim()) {
            return;
        }

        this.busy = true;
        this.error = '';
        this.result = null;

        try {
            const csrfToken = document.querySelector<HTMLMetaElement>(
                'meta[name="csrf-token"]',
            )?.content;

            if (!csrfToken) {
                throw new Error(
                    'Token keamanan tidak tersedia. Muat ulang halaman.',
                );
            }

            const response = await fetch(this.scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    payload: this.payload.trim(),
                    mode: this.mode,
                }),
            });
            const contentType = response.headers.get('content-type') ?? '';

            if (!contentType.includes('application/json')) {
                throw new Error(
                    response.status === 419
                        ? 'Sesi scanner kedaluwarsa. Muat ulang halaman scanner.'
                        : 'Server mengirim respons yang tidak dapat dibaca. Periksa koneksi lalu coba lagi.',
                );
            }

            const data = (await response.json()) as ScannerResponse;

            if (!response.ok && !data.message) {
                throw new Error('Permintaan gagal. Silakan coba lagi.');
            }

            this.result = data;
            if (data.ok) {
                this.payload = '';
            }
        } catch (exception) {
            this.error =
                exception instanceof TypeError
                    ? 'Koneksi server bermasalah. Periksa jaringan lalu coba lagi.'
                    : exception instanceof Error
                      ? exception.message
                      : 'Tiket gagal diproses.';
        } finally {
            this.busy = false;
        }
    },

    async startCamera() {
        if (!window.isSecureContext) {
            this.error =
                'Kamera membutuhkan HTTPS atau alamat localhost. Buka website melalui localhost atau gunakan HTTPS.';
            return;
        }

        if (!navigator.mediaDevices?.getUserMedia) {
            this.error =
                'Browser ini tidak mendukung akses kamera. Gunakan input manual.';
            return;
        }

        const video = document.getElementById('ticket-scanner-video');

        if (!(video instanceof HTMLVideoElement)) {
            this.error = 'Elemen kamera tidak tersedia. Muat ulang halaman.';
            return;
        }

        this.error = '';
        this.camera = true;
        const session = ++this.cameraSession;
        this.cameraReadTimeout = window.setTimeout(() => {
            if (session === this.cameraSession && this.camera) {
                this.error =
                    'QR belum terbaca. Pastikan kode terlihat jelas, cukup terang, dan berada di dalam bingkai.';
            }
        }, 12000);

        try {
            const { BrowserQRCodeReader } = await import('@zxing/browser');

            if (session !== this.cameraSession || !this.camera) {
                return;
            }

            const reader = new BrowserQRCodeReader();
            const controls = await reader.decodeFromVideoDevice(
                undefined,
                video,
                (result, error, callbackControls) => {
                    if (session !== this.cameraSession || !this.camera) {
                        callbackControls.stop();
                        return;
                    }

                    if (result) {
                        const payload = result.getText();
                        if (payload === this.lastScannedPayload) {
                            return;
                        }

                        this.lastScannedPayload = payload;
                        this.payload = payload;
                        if (this.cameraReadTimeout !== null) {
                            window.clearTimeout(this.cameraReadTimeout);
                            this.cameraReadTimeout = null;
                        }
                        void this.submit();
                        return;
                    }

                    if (error) {
                        const errorKind = error.getKind();

                        if (
                            errorKind === 'NotFoundException' ||
                            errorKind === 'ChecksumException' ||
                            errorKind === 'FormatException'
                        ) {
                            if (errorKind === 'NotFoundException') {
                                this.lastScannedPayload = '';
                            }
                            return;
                        }

                        this.error = error.message
                            ? `Pemindaian QR gagal: ${error.message}`
                            : `Pemindaian QR gagal (${errorKind}).`;
                    }
                },
            );

            if (session !== this.cameraSession || !this.camera) {
                controls.stop();
                return;
            }

            this.scannerControls = controls;
        } catch (exception) {
            if (session !== this.cameraSession) {
                return;
            }

            this.stopCamera();
            const errorName = exception instanceof Error ? exception.name : '';

            if (
                errorName === 'NotAllowedError' ||
                errorName === 'PermissionDeniedError'
            ) {
                this.error =
                    'Izin kamera ditolak untuk situs ini. Izinkan Kamera melalui ikon pengaturan di samping alamat website, lalu muat ulang halaman scanner.';
            } else if (errorName === 'NotFoundError') {
                this.error =
                    'Kamera tidak terdeteksi. Periksa kamera perangkat atau gunakan input manual.';
            } else {
                this.error =
                    exception instanceof Error
                        ? `Kamera tidak dapat dibuka: ${exception.message}`
                        : 'Kamera tidak dapat dibuka. Periksa izin browser.';
            }
        }
    },

    stopCamera() {
        this.camera = false;
        this.cameraSession += 1;
        if (this.cameraReadTimeout !== null) {
            window.clearTimeout(this.cameraReadTimeout);
            this.cameraReadTimeout = null;
        }
        this.scannerControls?.stop();
        this.scannerControls = null;
    },
}));

setupScrollReveal();
setupScrollProgress();

window.Alpine = Alpine;
Alpine.start();
