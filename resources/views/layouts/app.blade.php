<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' - ' . config('app.name') : config('app.name') }}</title>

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
        $bannerSistem = $user?->isPemilikUsaha()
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
                    <div class="mb-6 rounded-[12px] border px-4 py-3.5 text-sm {{ $bannerSistem->tipe === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-white border-slate-200 text-[#0F172A]' }}">
                        <p class="font-semibold">{{ $bannerSistem->judul }}</p>
                        <p class="text-xs mt-0.5 opacity-90">{{ $bannerSistem->pesan }}</p>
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
