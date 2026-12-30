<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php $webConfig = \App\Models\PengaturanWebsite::ambil(); @endphp
    <title>{{ isset($title) ? $title . ' - ' . ($webConfig->nama_aplikasi ?: config('app.name')) : ($webConfig->nama_aplikasi ?: config('app.name')) }}</title>
    @if ($webConfig->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $webConfig->logo_path) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] antialiased">
    @php
        $user = auth()->user();
        $usaha = $user?->usaha;
        $jumlahTerlambat = $usaha ? $usaha->invoices()->terlambat()->count() : 0;
        $jumlahBuktiTransfer = $usaha
            ? $usaha->invoices()->where('status', \App\Enums\StatusInvoice::BelumDibayar)->whereNotNull('bukti_transfer_path')->count()
            : 0;
        $bannerSistem = ($user?->isPemilikUsaha() || $user?->isStaf())
            ? \App\Models\PengumumanSistem::where('is_active', true)->latest('id')->first()
            : null;
    @endphp

    <div
        x-data="{ collapsed: false, mobileOpen: false }"
        class="min-h-screen flex"
    >
        <x-layout.sidebar :usaha="$usaha" />

        <div
            :class="collapsed ? 'lg:pl-[76px]' : 'lg:pl-64'"
            class="flex-1 flex flex-col min-w-0 transition-all duration-200"
        >
            <x-layout.topbar :jumlah-terlambat="$jumlahTerlambat" :jumlah-bukti-transfer="$jumlahBuktiTransfer" />

            <main class="flex-1 p-4 sm:p-6 lg:p-7 max-w-[1440px] w-full mx-auto">
                @if ($bannerSistem)
                    @php
                        $isWarn = $bannerSistem->tipe === 'warning';
                        $isSuccess = $bannerSistem->tipe === 'success';
                        $cardBanner = match (true) {
                            $isWarn => 'bg-amber-50/80 border-amber-200 border-l-amber-500 shadow-[0_2px_10px_rgba(245,158,11,0.08)]',
                            $isSuccess => 'bg-emerald-50/70 border-emerald-200 border-l-emerald-600 shadow-[0_2px_10px_rgba(5,150,105,0.07)]',
                            default => 'bg-white border-blue-200/80 border-l-[#1D4ED8] shadow-[0_2px_10px_rgba(29,78,216,0.06)]',
                        };
                        $iconBoxBanner = match (true) {
                            $isWarn => 'bg-amber-100 text-amber-700 border-amber-200',
                            $isSuccess => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                            default => 'bg-[#EFF6FF] text-[#1D4ED8] border-blue-200/80',
                        };
                        $badgeBanner = match (true) {
                            $isWarn => 'bg-amber-100 text-amber-800 border-amber-200',
                            $isSuccess => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            default => 'bg-blue-50 text-[#1D4ED8] border-blue-200',
                        };
                        $labelTipeBanner = match (true) {
                            $isWarn => 'Perhatian',
                            $isSuccess => 'Info Sukses',
                            default => 'Pengumuman',
                        };
                    @endphp
                    <div
                        x-data="{ tampil: !sessionStorage.getItem('tutup-banner-{{ $bannerSistem->id }}') }"
                        x-show="tampil"
                        x-transition.opacity
                        class="mb-6 rounded-[12px] border border-l-4 px-4 py-3.5 sm:px-5 sm:py-4 {{ $cardBanner }}"
                    >
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-[10px] border flex items-center justify-center shrink-0 {{ $iconBoxBanner }}">
                                @if ($isWarn)
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                @elseif ($isSuccess)
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                    </svg>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badgeBanner }}">
                                        {{ $labelTipeBanner }}
                                    </span>
                                    <h3 class="text-sm font-bold text-[#0F172A]">{{ $bannerSistem->judul }}</h3>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">{{ $bannerSistem->pesan }}</p>
                            </div>

                            <button
                                type="button"
                                @click="sessionStorage.setItem('tutup-banner-{{ $bannerSistem->id }}', '1'); tampil = false"
                                title="Tutup pengumuman"
                                aria-label="Tutup pengumuman"
                                class="p-1.5 rounded-[8px] text-slate-400 hover:text-[#0F172A] hover:bg-slate-900/5 transition-colors cursor-pointer shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <x-layout.footer />
        </div>
    </div>

    <x-ui.toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
