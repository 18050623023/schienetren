@php
    $brandName = $brandName ?? 'Schienetren';
    $primaryPalette = $primaryPalette ?? \Filament\Support\Colors\Color::Purple;
    $popularPlanId = $popularPlanId ?? null;

    $features = [
        [
            'title' => 'Servis & Kanban Teknisi',
            'desc' => 'Catat unit masuk lengkap dengan foto kondisi, kelola antrean kerja teknisi di papan Kanban, hingga pelanggan pantau status perbaikan secara mandiri.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />',
        ],
        [
            'title' => 'Kasir POS & Nota Instan',
            'desc' => 'Proses transaksi ritel & sparepart lebih cepat dengan dukungan diskon, pajak, multi metode pembayaran, serta cetak nota langsung.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />',
        ],
        [
            'title' => 'Inventori & Multi-Cabang',
            'desc' => 'Pantau stok di seluruh cabang dengan pelacakan nomor seri/IMEI, Purchase Order, mutasi stok antar cabang, dan audit Stock Opname.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />',
        ],
        [
            'title' => 'HR, Absensi GPS & Payroll',
            'desc' => 'Validasi kehadiran karyawan lewat GPS geofencing, atur jadwal shift, cuti, level keahlian teknisi, hingga perhitungan gaji & kompensasi.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />',
        ],
        [
            'title' => 'Keuangan & Jurnal Akuntansi',
            'desc' => 'Catat arus kas otomatis dari setiap transaksi servis & POS dengan pembukuan double-entry yang akurat dan transparan.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />',
        ],
        [
            'title' => 'Laporan & Isolasi Multi-Tenant',
            'desc' => 'Setiap bisnis memiliki database terisolasi yang aman dengan subdomain khusus serta laporan servis, inventori, HR, dan keuangan siap ekspor.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />',
        ],
    ];

    $steps = [
        [
            'num' => '01',
            'title' => 'Daftar & Pilih Paket',
            'desc' => 'Buat akun portal dalam hitungan detik dan pilih paket langganan yang paling sesuai dengan skala operasional bisnis Anda.',
        ],
        [
            'num' => '02',
            'title' => 'Siapkan Bisnis & Cabang',
            'desc' => 'Aktifkan subdomain bisnis Anda, tambahkan cabang, atur hak akses staf/teknisi, dan impor katalog produk serta sparepart.',
        ],
        [
            'num' => '03',
            'title' => 'Jalankan Operasional Real-Time',
            'desc' => 'Mulai terima order servis, transaksi kasir POS, pantau absensi GPS, dan akses laporan bisnis dari mana saja.',
        ],
    ];

    $faqs = [
        [
            'q' => 'Apakah data bisnis saya aman dan terpisah dari pengguna lain?',
            'a' => 'Ya. Setiap tenant memiliki database terisolasi dan subdomain tersendiri, sehingga data transaksi, pelanggan, inventori, dan keuangan Anda tidak bercampur dengan bisnis lain.',
        ],
        [
            'q' => 'Bisakah mengelola lebih dari satu cabang dalam satu akun?',
            'a' => 'Tentu. Anda dapat menambahkan beberapa cabang sesuai kuota paket, melakukan mutasi stok antar cabang, serta melihat laporan terpisah maupun konsolidasi.',
        ],
        [
            'q' => 'Apakah paket bisa di-upgrade sewaktu-waktu jika bisnis berkembang?',
            'a' => 'Bisa. Anda dapat melakukan upgrade paket atau membeli add-on kapasitas langsung melalui halaman Billing di Portal, dan perubahan fitur langsung aktif otomatis.',
        ],
        [
            'q' => 'Apakah pelanggan bisa mengecek status servis secara mandiri?',
            'a' => 'Ya. Setiap tiket servis dilengkapi tautan pelacakan status agar pelanggan dapat melihat progres pengerjaan, rincian biaya, dan dokumentasi foto tanpa harus terus menghubungi admin.',
        ],
        [
            'q' => 'Apakah absensi GPS bisa digunakan dari perangkat HP karyawan?',
            'a' => 'Bisa. Fitur absensi geofencing berbasis browser dapat langsung diakses melalui smartphone karyawan untuk validasi lokasi radius cabang secara real-time.',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $brandName }} — Platform Manajemen Servis, Retail &amp; Multi-Cabang</title>
    <meta name="description" content="Kelola bisnis pusat servis, toko retail, inventori multi-cabang, kasir POS, absensi GPS, dan keuangan dalam satu platform terpadu.">

    <!-- Filament Native Font: Inter -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Sync Primary Color Dynamically from Portal Panel -->
    <style>
        :root {
            @foreach ($primaryPalette as $shade => $value)
            --primary-{{ $shade }}: {{ $value }};
            @endforeach
        }

        body {
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }

        details > summary::-webkit-details-marker {
            display: none;
        }
    </style>
</head>
<body class="antialiased bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-white selection:bg-primary-600 selection:text-white">
    <div class="min-h-screen flex flex-col overflow-x-clip">

        <!-- Filament-Style Topbar -->
        <header class="sticky top-0 z-50 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-2xs">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Navigasi Utama">
                <div class="flex items-center justify-between h-16">
                    <!-- Brand -->
                    <a href="#" class="flex items-center gap-2.5 group focus:outline-none">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-600 text-white shadow-xs group-hover:bg-primary-500 transition-colors">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </span>
                        <span class="font-bold text-lg tracking-tight text-zinc-950 dark:text-white">{{ $brandName }}</span>
                    </a>

                    <!-- Desktop Menu -->
                    <div class="hidden md:flex items-center gap-1">
                        <a href="#fitur" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors">Fitur</a>
                        <a href="#cara-kerja" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors">Cara Kerja</a>
                        <a href="#pricing" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors">Harga</a>
                        <a href="#faq" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors">FAQ</a>
                    </div>

                    <!-- Desktop Auth Actions (Filament Button Style) -->
                    <div class="hidden md:flex items-center gap-2.5">
                        @if (Route::has('login'))
                            @auth
                                <a href="{{ url('/portal') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-colors">
                                    Buka Portal
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-lg bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-semibold text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-colors">
                                        Daftar Sekarang
                                    </a>
                                @endif
                            @endauth
                        @endif
                    </div>

                    <!-- Mobile Menu Toggle -->
                    <button
                        type="button"
                        id="mobile-menu-btn"
                        aria-controls="mobile-menu"
                        aria-expanded="false"
                        class="md:hidden inline-flex items-center justify-center rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
                    >
                        <span class="sr-only">Buka menu navigasi</span>
                        <svg id="icon-menu-open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg id="icon-menu-close" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Mobile Drawer -->
                <div id="mobile-menu" class="hidden md:hidden pb-4 pt-2 border-t border-zinc-200 dark:border-white/10 space-y-1">
                    <a href="#fitur" class="mobile-nav-link block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/5">Fitur</a>
                    <a href="#cara-kerja" class="mobile-nav-link block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/5">Cara Kerja</a>
                    <a href="#pricing" class="mobile-nav-link block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/5">Harga</a>
                    <a href="#faq" class="mobile-nav-link block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/5">FAQ</a>
                    <div class="pt-3 mt-2 border-t border-zinc-200 dark:border-white/10 flex flex-col gap-2">
                        @if (Route::has('login'))
                            @auth
                                <a href="{{ url('/portal') }}" class="w-full text-center rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500">Buka Portal</a>
                            @else
                                <a href="{{ route('login') }}" class="w-full text-center rounded-lg bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-semibold text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15">Masuk</a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="w-full text-center rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-primary-500">Daftar Sekarang</a>
                                @endif
                            @endauth
                        @endif
                    </div>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <!-- Hero Section -->
            <section class="relative pt-14 pb-20 sm:pt-20 sm:pb-24">
                <!-- Subtle Primary Top Glow -->
                <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-96 bg-gradient-to-b from-primary-500/[0.08] via-primary-500/[0.02] to-transparent dark:from-primary-500/[0.12] dark:via-primary-500/[0.03] dark:to-transparent"></div>

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-3xl mx-auto text-center">
                        <!-- Filament-Style Soft Ring Badge -->
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            <span class="h-1.5 w-1.5 rounded-full bg-primary-600 dark:bg-primary-400"></span>
                            Platform Operasional Servis, Retail &amp; Multi-Cabang
                        </span>

                        <h1 class="mt-5 text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950 dark:text-white leading-[1.15]">
                            Kelola Bisnis Servis &amp; Toko Multi-Cabang dalam
                            <span class="text-primary-600 dark:text-primary-400">Satu Panel Terpadu</span>
                        </h1>

                        <p class="mt-5 text-base sm:text-lg leading-relaxed text-zinc-600 dark:text-zinc-400 max-w-2xl mx-auto">
                            Satukan antrean servis &amp; Kanban teknisi, kasir POS, stok serial antar cabang, absensi GPS geofencing, hingga pembukuan keuangan otomatis dalam antarmuka yang cepat dan rapi.
                        </p>

                        <!-- Filament-Style CTA Row -->
                        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                            @auth
                                <a href="{{ url('/portal') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-colors">
                                    Masuk ke Portal Saya
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 transition-colors">
                                    Mulai Sekarang
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @endauth
                            <a href="#pricing" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-white dark:bg-white/5 px-5 py-2.5 text-sm font-semibold text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 shadow-xs hover:bg-zinc-50 dark:hover:bg-white/10 transition-colors">
                                Lihat Paket Harga
                            </a>
                        </div>

                        <!-- Quick Highlights -->
                        <div class="mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-primary-600 dark:text-primary-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                Database Tenant Terisolasi
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-primary-600 dark:text-primary-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                Sinkronisasi Multi-Cabang
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-primary-600 dark:text-primary-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                Siap Pakai Tanpa Instalasi Server
                            </span>
                        </div>
                    </div>

                    <!-- Filament-Style Dashboard Preview -->
                    <div class="mt-12 sm:mt-14 max-w-5xl mx-auto">
                        <!-- Filament Tabs Container -->
                        <div class="flex justify-center mb-4">
                            <div class="inline-flex flex-wrap justify-center gap-1 rounded-xl bg-white dark:bg-zinc-900 p-1.5 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs" role="tablist" aria-label="Pratinjau Modul Aplikasi">
                                <button type="button" role="tab" aria-selected="true" data-preview-tab="kanban" class="preview-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-semibold transition-colors bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" /></svg>
                                    Kanban Teknisi
                                </button>
                                <button type="button" role="tab" aria-selected="false" data-preview-tab="pos" class="preview-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-semibold transition-colors text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272" /></svg>
                                    Kasir POS &amp; Stok
                                </button>
                                <button type="button" role="tab" aria-selected="false" data-preview-tab="hr" class="preview-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-semibold transition-colors text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                    Absensi GPS &amp; HR
                                </button>
                            </div>
                        </div>

                        <!-- Filament Section Frame -->
                        <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-lg shadow-zinc-950/5 dark:shadow-black/40 overflow-hidden">
                            <!-- Mini Panel Topbar -->
                            <div class="flex items-center justify-between px-4 py-2.5 border-b border-zinc-200 dark:border-white/10 bg-zinc-50/80 dark:bg-white/[0.02]">
                                <div class="flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"></span>
                                    <span class="h-2.5 w-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"></span>
                                    <span class="h-2.5 w-2.5 rounded-full bg-zinc-300 dark:bg-zinc-700"></span>
                                </div>
                                <div class="hidden sm:flex items-center gap-1.5 rounded-md bg-white dark:bg-zinc-950 px-2.5 py-1 text-xs text-zinc-500 dark:text-zinc-400 ring-1 ring-zinc-950/5 dark:ring-white/10">
                                    <svg class="h-3.5 w-3.5 text-emerald-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" /></svg>
                                    <span>toko-anda.{{ config('tenancy.main_domain', 'schienetren.test') }}/admin</span>
                                </div>
                                <span class="inline-flex items-center rounded-md bg-primary-50 px-2 py-0.5 text-[11px] font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    Cabang Pusat
                                </span>
                            </div>

                            <!-- Preview Panel 1: Kanban Teknisi -->
                            <div data-preview-panel="kanban" class="p-5 sm:p-6 bg-zinc-50 dark:bg-zinc-950/70">
                                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                                    <div>
                                        <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Papan Kanban Teknisi</h3>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Kelola antrean pengerjaan &amp; perbarui progres pelacakan pelanggan</p>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="rounded-md bg-white dark:bg-zinc-900 px-2.5 py-1 font-medium text-zinc-700 dark:text-zinc-300 ring-1 ring-zinc-950/10 dark:ring-white/10">12 Tiket Aktif</span>
                                        <span class="rounded-lg bg-primary-600 px-3 py-1 font-semibold text-white shadow-xs">+ Terima Servis</span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-left">
                                    <!-- Col 1 -->
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-3.5 space-y-2.5 shadow-2xs">
                                        <div class="flex items-center justify-between pb-1">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                                                <span class="h-2 w-2 rounded-full bg-amber-500"></span> Antrean Diagnosa
                                            </span>
                                            <span class="rounded-md bg-zinc-100 dark:bg-white/10 px-1.5 py-0.5 text-[11px] font-medium text-zinc-600 dark:text-zinc-300 tabular-nums">3</span>
                                        </div>
                                        <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] ring-1 ring-zinc-950/5 dark:ring-white/10 p-3">
                                            <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400">
                                                <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">#SRV-2409</span>
                                                <span>10 mnt lalu</span>
                                            </div>
                                            <p class="mt-1 text-xs font-semibold text-zinc-950 dark:text-white">MacBook Pro M2 14"</p>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Mati total, cek IC power</p>
                                            <div class="mt-2.5 flex items-center justify-between">
                                                <span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-400 dark:ring-amber-400/30">Prioritas</span>
                                                <span class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300">Budi S.</span>
                                            </div>
                                        </div>
                                        <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] ring-1 ring-zinc-950/5 dark:ring-white/10 p-3">
                                            <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400">
                                                <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">#SRV-2410</span>
                                                <span>28 mnt lalu</span>
                                            </div>
                                            <p class="mt-1 text-xs font-semibold text-zinc-950 dark:text-white">ASUS ROG Strix G15</p>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Overheat &amp; ganti thermal paste</p>
                                        </div>
                                    </div>

                                    <!-- Col 2 -->
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-primary-600/25 dark:ring-primary-400/30 p-3.5 space-y-2.5 shadow-2xs">
                                        <div class="flex items-center justify-between pb-1">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                                                <span class="h-2 w-2 rounded-full bg-primary-500"></span> Sedang Dikerjakan
                                            </span>
                                            <span class="rounded-md bg-primary-50 dark:bg-primary-400/10 px-1.5 py-0.5 text-[11px] font-medium text-primary-700 dark:text-primary-400 tabular-nums">4</span>
                                        </div>
                                        <div class="rounded-lg bg-primary-50/40 dark:bg-primary-400/[0.06] ring-1 ring-primary-600/20 dark:ring-primary-400/25 p-3">
                                            <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400">
                                                <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">#SRV-2405</span>
                                                <span class="text-primary-600 dark:text-primary-400 font-semibold tabular-nums">75%</span>
                                            </div>
                                            <p class="mt-1 text-xs font-semibold text-zinc-950 dark:text-white">iPhone 14 Pro Max</p>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Ganti LCD Original + QC Face ID</p>
                                            <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-800 overflow-hidden">
                                                <div class="h-full w-3/4 rounded-full bg-primary-600 dark:bg-primary-400"></div>
                                            </div>
                                            <div class="mt-2.5 flex items-center justify-between text-[11px]">
                                                <span class="text-zinc-500 dark:text-zinc-400">Teknisi: Raka</span>
                                                <span class="font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">Rp2.450.000</span>
                                            </div>
                                        </div>
                                        <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] ring-1 ring-zinc-950/5 dark:ring-white/10 p-3">
                                            <div class="flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400">
                                                <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">#SRV-2406</span>
                                                <span>Sparepart OK</span>
                                            </div>
                                            <p class="mt-1 text-xs font-semibold text-zinc-950 dark:text-white">Lenovo ThinkPad X1</p>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Upgrade SSD NVMe 1TB + instalasi OS</p>
                                        </div>
                                    </div>

                                    <!-- Col 3 -->
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-3.5 space-y-2.5 shadow-2xs">
                                        <div class="flex items-center justify-between pb-1">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Siap Diambil
                                            </span>
                                            <span class="rounded-md bg-emerald-50 dark:bg-emerald-400/10 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-400 tabular-nums">5</span>
                                        </div>
                                        <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] ring-1 ring-zinc-950/5 dark:ring-white/10 p-3">
                                            <div class="flex items-center justify-between text-[11px]">
                                                <span class="font-mono font-semibold text-emerald-700 dark:text-emerald-400">#SRV-2398</span>
                                                <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/30">QC Lolos</span>
                                            </div>
                                            <p class="mt-1 text-xs font-semibold text-zinc-950 dark:text-white">Samsung S23 Ultra</p>
                                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Ganti baterai + kalibrasi charging</p>
                                            <div class="mt-2.5 flex items-center justify-between text-[11px]">
                                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">Link tracking terkirim</span>
                                                <span class="font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">Rp780.000</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Panel 2: POS & Stok -->
                            <div data-preview-panel="pos" class="hidden p-5 sm:p-6 bg-zinc-50 dark:bg-zinc-950/70 text-left">
                                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                    <div class="md:col-span-3 rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-4">
                                        <div class="flex items-center justify-between mb-3">
                                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Katalog Sparepart &amp; Retail</h3>
                                            <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Stok Cabang Pusat</span>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div class="rounded-lg ring-1 ring-primary-600/30 dark:ring-primary-400/30 bg-primary-50/40 dark:bg-primary-400/[0.06] p-3">
                                                <p class="text-xs font-semibold text-zinc-950 dark:text-white">SSD NVMe 1TB Gen4</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">SN Terlacak • Stok: 14</p>
                                                <p class="mt-2 text-xs font-bold text-primary-600 dark:text-primary-400 tabular-nums">Rp1.150.000</p>
                                            </div>
                                            <div class="rounded-lg ring-1 ring-zinc-950/5 dark:ring-white/10 bg-zinc-50/70 dark:bg-white/[0.02] p-3">
                                                <p class="text-xs font-semibold text-zinc-950 dark:text-white">Adaptor USB-C 65W</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">Aksesoris • Stok: 28</p>
                                                <p class="mt-2 text-xs font-bold text-zinc-900 dark:text-white tabular-nums">Rp325.000</p>
                                            </div>
                                            <div class="rounded-lg ring-1 ring-zinc-950/5 dark:ring-white/10 bg-zinc-50/70 dark:bg-white/[0.02] p-3">
                                                <p class="text-xs font-semibold text-zinc-950 dark:text-white">RAM DDR5 16GB</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">SN Terlacak • Stok: 9</p>
                                                <p class="mt-2 text-xs font-bold text-zinc-900 dark:text-white tabular-nums">Rp890.000</p>
                                            </div>
                                            <div class="rounded-lg ring-1 ring-zinc-950/5 dark:ring-white/10 bg-zinc-50/70 dark:bg-white/[0.02] p-3">
                                                <p class="text-xs font-semibold text-zinc-950 dark:text-white">Thermal Paste Pro</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">Consumable • Stok: 42</p>
                                                <p class="mt-2 text-xs font-bold text-zinc-900 dark:text-white tabular-nums">Rp95.000</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="md:col-span-2 rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-4 flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between pb-2.5 border-b border-zinc-200 dark:border-white/10">
                                                <span class="text-xs font-semibold text-zinc-950 dark:text-white">Keranjang Kasir #INV-882</span>
                                                <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400">QRIS / Tunai</span>
                                            </div>
                                            <div class="mt-3 space-y-2.5 text-xs">
                                                <div class="flex justify-between">
                                                    <div>
                                                        <p class="font-medium text-zinc-900 dark:text-zinc-100">SSD NVMe 1TB Gen4</p>
                                                        <p class="text-[10px] font-mono text-zinc-500">SN: NV4-9910283 • 1x</p>
                                                    </div>
                                                    <span class="font-semibold text-zinc-900 dark:text-white tabular-nums">Rp1.150.000</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <div>
                                                        <p class="font-medium text-zinc-900 dark:text-zinc-100">Thermal Paste Pro</p>
                                                        <p class="text-[10px] text-zinc-500">1x</p>
                                                    </div>
                                                    <span class="font-semibold text-zinc-900 dark:text-white tabular-nums">Rp95.000</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-4 pt-3 border-t border-zinc-200 dark:border-white/10">
                                            <div class="flex justify-between text-xs text-zinc-500 dark:text-zinc-400">
                                                <span>Diskon Member</span>
                                                <span class="text-emerald-600 dark:text-emerald-400 tabular-nums">-Rp45.000</span>
                                            </div>
                                            <div class="mt-1.5 flex justify-between text-sm font-bold text-zinc-950 dark:text-white">
                                                <span>Total Bayar</span>
                                                <span class="tabular-nums">Rp1.200.000</span>
                                            </div>
                                            <div class="mt-3 w-full rounded-lg bg-primary-600 py-2 text-center text-xs font-semibold text-white shadow-xs">
                                                Proses Pembayaran &amp; Cetak Nota
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Panel 3: HR & Absensi GPS -->
                            <div data-preview-panel="hr" class="hidden p-5 sm:p-6 bg-zinc-50 dark:bg-zinc-950/70 text-left">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-4">
                                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Status Geofencing Cabang</p>
                                        <div class="mt-3 flex items-center gap-3">
                                            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-400/10 text-emerald-600 dark:text-emerald-400 ring-1 ring-inset ring-emerald-600/20 dark:ring-emerald-400/30">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                            </span>
                                            <div>
                                                <p class="text-sm font-semibold text-zinc-950 dark:text-white">Dalam Radius (18m)</p>
                                                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Validasi GPS &amp; Selfie Aktif</p>
                                            </div>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-2 text-center">
                                            <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] p-2.5 ring-1 ring-zinc-950/5 dark:ring-white/10">
                                                <p class="text-lg font-bold text-primary-600 dark:text-primary-400 tabular-nums">18/20</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Hadir Hari Ini</p>
                                            </div>
                                            <div class="rounded-lg bg-zinc-50 dark:bg-white/[0.03] p-2.5 ring-1 ring-zinc-950/5 dark:ring-white/10">
                                                <p class="text-lg font-bold text-zinc-950 dark:text-white tabular-nums">3</p>
                                                <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Shift Aktif</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="md:col-span-2 rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-4">
                                        <div class="flex items-center justify-between mb-3">
                                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Kehadiran &amp; Payroll Otomatis</h3>
                                            <span class="rounded-md bg-primary-50 px-2 py-0.5 text-[11px] font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400">Shift Pagi</span>
                                        </div>
                                        <div class="divide-y divide-zinc-200 dark:divide-white/10 text-xs">
                                            <div class="py-2.5 flex items-center justify-between">
                                                <div>
                                                    <p class="font-semibold text-zinc-950 dark:text-white">Raka Pratama</p>
                                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Teknisi Senior • Cabang Pusat</p>
                                                </div>
                                                <div class="text-right">
                                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400">Tepat Waktu</span>
                                                    <p class="text-[11px] text-zinc-500 mt-0.5 tabular-nums">08:47 WIB</p>
                                                </div>
                                            </div>
                                            <div class="py-2.5 flex items-center justify-between">
                                                <div>
                                                    <p class="font-semibold text-zinc-950 dark:text-white">Dina Lestari</p>
                                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Kasir &amp; Admin • Cabang Timur</p>
                                                </div>
                                                <div class="text-right">
                                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400">Tepat Waktu</span>
                                                    <p class="text-[11px] text-zinc-500 mt-0.5 tabular-nums">08:55 WIB</p>
                                                </div>
                                            </div>
                                            <div class="py-2.5 flex items-center justify-between">
                                                <div>
                                                    <p class="font-semibold text-zinc-950 dark:text-white">Budi Santoso</p>
                                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Teknisi Hardware • Cabang Pusat</p>
                                                </div>
                                                <div class="text-right">
                                                    <span class="inline-flex rounded-md bg-primary-50 px-2 py-0.5 text-[10px] font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400">Cuti Disetujui</span>
                                                    <p class="text-[11px] text-zinc-500 mt-0.5">Sisa cuti: 9 hari</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features Section -->
            <section id="fitur" class="py-16 sm:py-24 border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900/40">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl mx-auto text-center">
                        <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            Fitur Lengkap
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-4xl font-bold tracking-tight text-zinc-950 dark:text-white">
                            Semua Modul Penting untuk Bisnis Servis &amp; Retail Modern
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                            Dirancang khusus mengikuti alur kerja harian bengkel, service center elektronik, dan toko multi-cabang.
                        </p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($features as $feature)
                            <div class="group rounded-xl bg-white dark:bg-zinc-900 p-6 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs hover:ring-primary-600/30 dark:hover:ring-primary-400/30 transition-all">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        {!! $feature['icon'] !!}
                                    </svg>
                                </div>
                                <h3 class="mt-4 text-base font-semibold text-zinc-950 dark:text-white">{{ $feature['title'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $feature['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- How It Works Section -->
            <section id="cara-kerja" class="py-16 sm:py-24 border-t border-zinc-200 dark:border-white/10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl mx-auto text-center">
                        <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            Alur Mulai Cepat
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-4xl font-bold tracking-tight text-zinc-950 dark:text-white">
                            Aktifkan Operasional Bisnis dalam 3 Langkah
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                            Tidak perlu tim IT khusus. Daftar, konfigurasi cabang, dan bisnis Anda langsung siap berjalan.
                        </p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($steps as $step)
                            <div class="rounded-xl bg-white dark:bg-zinc-900 p-6 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-primary-600 text-white text-sm font-bold shadow-xs tabular-nums">
                                    {{ $step['num'] }}
                                </span>
                                <h3 class="mt-4 text-base font-semibold text-zinc-950 dark:text-white">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $step['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Pricing Section -->
            <section id="pricing" class="py-16 sm:py-24 border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900/40">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl mx-auto text-center">
                        <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            Paket Harga
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-4xl font-bold tracking-tight text-zinc-950 dark:text-white">
                            Harga Transparan Sesuai Skala Bisnis Anda
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-zinc-600 dark:text-zinc-400">
                            Pilih paket yang tepat untuk memulai. Upgrade kapasitas cabang, pengguna, atau modul kapan saja langsung dari Portal.
                        </p>
                    </div>

                    @if ($plans->isNotEmpty())
                        <div class="mt-12 grid grid-cols-1 md:grid-cols-2 {{ $plans->count() >= 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2 max-w-4xl mx-auto' }} gap-6 items-stretch">
                            @foreach ($plans as $plan)
                                @php
                                    $isPopular = $popularPlanId !== null && $plan->id === $popularPlanId;
                                    $allFeatures = is_array($plan->features) ? $plan->features : [];

                                    $limitFeatures = [];
                                    $boolFeatures = [];
                                    foreach ($allFeatures as $code => $item) {
                                        $type = $item['type'] ?? null;
                                        $val = $item['value'] ?? null;
                                        $name = $item['name'] ?? \Illuminate\Support\Str::headline($code);
                                        $description = $item['description'] ?? null;
                                        $serviceOnly = !empty($item['service_only']);
                                        if ($type === 'boolean' || is_bool($val)) {
                                            if (filter_var($val, FILTER_VALIDATE_BOOLEAN) || $val === '1' || $val === 1) {
                                                $boolFeatures[] = [
                                                    'name' => $name,
                                                    'value' => null,
                                                    'description' => $description,
                                                    'service_only' => $serviceOnly,
                                                ];
                                            }
                                        } else {
                                            $formattedVal = is_numeric($val) ? number_format((float) $val, 0, ',', '.') : $val;
                                            $limitFeatures[] = [
                                                'name' => $name,
                                                'value' => $formattedVal,
                                                'description' => $description,
                                                'service_only' => $serviceOnly,
                                            ];
                                        }
                                    }
                                    $displayFeatures = array_merge($limitFeatures, $boolFeatures);
                                    $visibleLimit = 8;
                                    $extraCount = max(0, count($displayFeatures) - $visibleLimit);
                                @endphp

                                <div class="relative flex flex-col justify-between rounded-xl bg-white dark:bg-zinc-900 p-6 sm:p-7 transition-all {{ $isPopular ? 'ring-2 ring-primary-600 dark:ring-primary-500 shadow-lg shadow-primary-600/10' : 'ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs hover:ring-zinc-950/15 dark:hover:ring-white/20' }}">
                                    @if ($isPopular)
                                        <div class="absolute -top-3 left-6">
                                            <span class="inline-flex items-center rounded-md bg-primary-600 px-2.5 py-0.5 text-xs font-semibold text-white shadow-xs whitespace-nowrap">
                                                Paling Populer
                                            </span>
                                        </div>
                                    @endif

                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <h3 class="text-lg font-bold text-zinc-950 dark:text-white">{{ $plan->name }}</h3>
                                            <span class="inline-flex items-center rounded-md bg-zinc-100 dark:bg-white/10 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                                                {{ $plan->duration }} {{ $plan->duration_unit }}
                                            </span>
                                        </div>
                                        <p class="mt-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                            {{ $isPopular ? 'Paket paling banyak dipilih oleh pengguna aktif.' : 'Solusi praktis untuk mendukung operasional bisnis Anda.' }}
                                        </p>

                                        <div class="mt-5 flex items-baseline gap-1.5 pb-5 border-b border-zinc-200 dark:border-white/10">
                                            <span class="text-3xl font-bold tracking-tight text-zinc-950 dark:text-white tabular-nums">
                                                Rp{{ number_format($plan->price, 0, ',', '.') }}
                                            </span>
                                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                                                / {{ $plan->duration }} {{ $plan->duration_unit }}
                                            </span>
                                        </div>

                                        <ul role="list" class="mt-5 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-300" data-plan-list="{{ $plan->id }}">
                                            @forelse ($displayFeatures as $index => $feat)
                                                <li class="flex items-start gap-2.5 {{ $index >= $visibleLimit ? 'hidden extra-feature' : '' }}">
                                                    <svg class="h-5 w-5 shrink-0 mt-0.5 text-primary-600 dark:text-primary-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span class="leading-snug block">
                                                        <span class="inline-flex flex-wrap items-center gap-1.5">
                                                            @if ($feat['value'] !== null)
                                                                <span class="text-zinc-600 dark:text-zinc-400">{{ $feat['name'] }}:</span>
                                                                <strong class="font-semibold text-zinc-950 dark:text-white tabular-nums">{{ $feat['value'] }}</strong>
                                                            @else
                                                                <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $feat['name'] }}</span>
                                                            @endif
                                                            @if (!empty($feat['service_only']))
                                                                <span class="inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-500/15 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                                                    Khusus Servis
                                                                </span>
                                                            @endif
                                                        </span>
                                                        @if (!empty($feat['description']))
                                                            <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ $feat['description'] }}</span>
                                                        @endif
                                                    </span>
                                                </li>
                                            @empty
                                                <li class="text-zinc-400 italic">Detail fitur belum tersedia.</li>
                                            @endforelse
                                        </ul>

                                        @if ($extraCount > 0)
                                            <button
                                                type="button"
                                                data-toggle-plan="{{ $plan->id }}"
                                                data-extra-count="{{ $extraCount }}"
                                                class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300 transition-colors"
                                            >
                                                <span>Lihat +{{ $extraCount }} fitur lainnya</span>
                                                <svg class="h-3.5 w-3.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="mt-7 pt-2">
                                        @auth
                                            <a href="{{ route('filament.portal.pages.checkout', ['plan_id' => $plan->id]) }}" class="block w-full rounded-lg py-2.5 px-4 text-center text-sm font-semibold transition-colors {{ $isPopular ? 'bg-primary-600 text-white shadow-xs hover:bg-primary-500' : 'bg-white dark:bg-white/5 text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 hover:bg-zinc-50 dark:hover:bg-white/10 shadow-xs' }}">
                                                Checkout Sekarang
                                            </a>
                                        @else
                                            <a href="{{ route('filament.portal.auth.register', ['plan_id' => $plan->id]) }}" class="block w-full rounded-lg py-2.5 px-4 text-center text-sm font-semibold transition-colors {{ $isPopular ? 'bg-primary-600 text-white shadow-xs hover:bg-primary-500' : 'bg-white dark:bg-white/5 text-zinc-950 dark:text-white ring-1 ring-zinc-950/10 dark:ring-white/15 hover:bg-zinc-50 dark:hover:bg-white/10 shadow-xs' }}">
                                                Pilih Paket {{ $plan->name }}
                                            </a>
                                        @endauth
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-12 rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 p-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada paket langganan yang aktif saat ini. Silakan kembali beberapa saat lagi.
                        </div>
                    @endif
                </div>
            </section>

            <!-- FAQ Section -->
            <section id="faq" class="py-16 sm:py-24 border-t border-zinc-200 dark:border-white/10">
                <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <span class="inline-flex items-center rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400 dark:ring-primary-400/30">
                            Pertanyaan Umum
                        </span>
                        <h2 class="mt-3 text-2xl sm:text-4xl font-bold tracking-tight text-zinc-950 dark:text-white">
                            Yang Sering Ditanyakan
                        </h2>
                    </div>

                    <div class="mt-10 rounded-xl bg-white dark:bg-zinc-900 ring-1 ring-zinc-950/5 dark:ring-white/10 shadow-xs divide-y divide-zinc-200 dark:divide-white/10 overflow-hidden">
                        @foreach ($faqs as $faq)
                            <details class="group px-6 py-4">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-left text-sm font-semibold text-zinc-950 dark:text-white">
                                    <span>{{ $faq['q'] }}</span>
                                    <svg class="h-4 w-4 shrink-0 text-zinc-400 group-open:text-primary-600 dark:group-open:text-primary-400 transition-transform duration-200 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </summary>
                                <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                                    {{ $faq['a'] }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Closing CTA Banner (Filament Card Style with Primary Accent) -->
            <section class="pb-16 sm:pb-24 px-4 sm:px-6 lg:px-8">
                <div class="max-w-5xl mx-auto rounded-xl bg-primary-600 dark:bg-primary-700 px-6 py-12 sm:px-12 sm:py-14 text-center shadow-sm ring-1 ring-inset ring-white/15">
                    <div class="max-w-2xl mx-auto">
                        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                            Siap Merapikan Operasional Servis &amp; Toko Anda Hari Ini?
                        </h2>
                        <p class="mt-3 text-sm sm:text-base text-primary-100 leading-relaxed">
                            Tinggalkan pencatatan manual yang rawan selisih. Mulai gunakan {{ $brandName }} dan pantau seluruh cabang Anda secara real-time.
                        </p>
                        <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3">
                            @auth
                                <a href="{{ url('/portal') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-primary-700 shadow-xs hover:bg-primary-50 transition-colors">
                                    Buka Portal Sekarang
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-primary-700 shadow-xs hover:bg-primary-50 transition-colors">
                                    Buat Akun Sekarang
                                </a>
                                <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg bg-white/10 px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/25 hover:bg-white/20 transition-colors">
                                    Sudah Punya Akun? Masuk
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-zinc-200 dark:border-white/10 bg-white dark:bg-zinc-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                    <div class="max-w-sm">
                        <a href="#" class="inline-flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-600 text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                </svg>
                            </span>
                            <span class="font-bold text-base text-zinc-950 dark:text-white">{{ $brandName }}</span>
                        </a>
                        <p class="mt-2.5 text-xs sm:text-sm text-zinc-500 dark:text-zinc-400">
                            Platform SaaS terpadu untuk operasional pusat servis, penjualan ritel POS, inventori multi-cabang, HR, dan akuntansi bisnis.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                        <a href="#fitur" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Fitur</a>
                        <a href="#cara-kerja" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Cara Kerja</a>
                        <a href="#pricing" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Harga</a>
                        <a href="#faq" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">FAQ</a>
                        @if (Route::has('login'))
                            @auth
                                <a href="{{ url('/portal') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Portal</a>
                            @else
                                <a href="{{ route('login') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">Masuk</a>
                            @endauth
                        @endif
                    </div>
                </div>

                <div class="mt-7 pt-6 border-t border-zinc-200 dark:border-white/10 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                    <p>&copy; {{ date('Y') }} {{ $brandName }}. Seluruh hak cipta dilindungi.</p>
                    <p>Tema otomatis menyesuaikan perangkat Anda.</p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mobile navigation toggle
            const menuBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            const iconOpen = document.getElementById('icon-menu-open');
            const iconClose = document.getElementById('icon-menu-close');

            if (menuBtn && mobileMenu) {
                const toggleMenu = (forceClose = false) => {
                    const isHidden = forceClose ? true : !mobileMenu.classList.contains('hidden');
                    mobileMenu.classList.toggle('hidden', isHidden);
                    iconOpen.classList.toggle('hidden', !isHidden);
                    iconClose.classList.toggle('hidden', isHidden);
                    menuBtn.setAttribute('aria-expanded', String(!isHidden));
                };

                menuBtn.addEventListener('click', () => toggleMenu());
                mobileMenu.querySelectorAll('.mobile-nav-link').forEach((link) => {
                    link.addEventListener('click', () => toggleMenu(true));
                });
            }

            // Interactive hero preview tabs (Filament tab style)
            const tabs = document.querySelectorAll('[data-preview-tab]');
            const panels = document.querySelectorAll('[data-preview-panel]');
            const activeClasses = ['bg-primary-50', 'text-primary-600', 'dark:bg-primary-400/10', 'dark:text-primary-400'];
            const inactiveClasses = ['text-zinc-600', 'hover:bg-zinc-50', 'hover:text-zinc-900', 'dark:text-zinc-400', 'dark:hover:bg-white/5', 'dark:hover:text-white'];

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    const target = tab.dataset.previewTab;
                    tabs.forEach((t) => {
                        const isActive = t.dataset.previewTab === target;
                        t.setAttribute('aria-selected', String(isActive));
                        t.classList.remove(...(isActive ? inactiveClasses : activeClasses));
                        t.classList.add(...(isActive ? activeClasses : inactiveClasses));
                    });
                    panels.forEach((panel) => {
                        panel.classList.toggle('hidden', panel.dataset.previewPanel !== target);
                    });
                });
            });

            // Expand/collapse extra pricing features
            document.querySelectorAll('[data-toggle-plan]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const planId = btn.dataset.togglePlan;
                    const extraCount = btn.dataset.extraCount;
                    const list = document.querySelector(`[data-plan-list="${planId}"]`);
                    if (!list) return;

                    const extras = list.querySelectorAll('.extra-feature');
                    const isExpanded = btn.dataset.expanded === 'true';
                    extras.forEach((el) => el.classList.toggle('hidden', isExpanded));

                    btn.dataset.expanded = String(!isExpanded);
                    btn.querySelector('span').textContent = isExpanded
                        ? `Lihat +${extraCount} fitur lainnya`
                        : 'Sembunyikan fitur tambahan';
                    btn.querySelector('svg').classList.toggle('rotate-180', !isExpanded);
                });
            });
        });
    </script>
</body>
</html>
