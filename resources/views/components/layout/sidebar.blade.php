@props(['usaha' => null])

@php
    $user = auth()->user();
    $isPemilik = $user?->isPemilikUsaha();
    $isStaf = $user?->isStaf();
    $isAdmin = $user?->isSuperAdmin();
    $webConfig = \App\Models\PengaturanWebsite::ambil();
@endphp

<!-- Overlay Mobile (< 1024px) -->
<div
    x-show="mobileOpen"
    x-transition.opacity
    x-cloak
    @click="mobileOpen = false"
    class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
    aria-hidden="true"
></div>

<aside
    :class="[
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        collapsed ? 'lg:w-[76px]' : 'lg:w-64'
    ]"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-white text-slate-700 flex flex-col transition-all duration-200 border-r border-slate-200/90 select-none"
    aria-label="Navigasi Utama"
>
    <!-- Logo -->
    <div :class="collapsed ? 'lg:justify-center lg:px-2' : 'justify-between px-4'" class="h-16 flex items-center border-b border-slate-200/80 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-[10px] bg-[#EFF6FF] border border-blue-200 flex items-center justify-center shrink-0 overflow-hidden">
                @php
                    $tampilkanLogoWebsite = (request()->routeIs('admin.*') || $isAdmin) && $webConfig->logo_path;
                    $logoSidebar = $tampilkanLogoWebsite
                        ? $webConfig->logo_path
                        : ($usaha?->logo_path ?: $webConfig->logo_path);
                    $altLogoSidebar = $tampilkanLogoWebsite || ! $usaha?->logo_path
                        ? 'Logo ' . ($webConfig->nama_aplikasi ?: config('app.name'))
                        : 'Logo ' . $usaha->nama_usaha;
                @endphp
                @if ($logoSidebar)
                    <img src="{{ asset('storage/' . $logoSidebar) }}" alt="{{ $altLogoSidebar }}" class="w-full h-full object-contain p-0.5 bg-white">
                @else
                    <svg class="w-5 h-5 text-[#1D4ED8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                @endif
            </div>
            <div x-show="!collapsed" class="min-w-0">
                <span class="block text-sm font-bold text-[#0F172A] tracking-tight truncate">{{ $webConfig->nama_aplikasi ?: config('app.name') }}</span>
                <span class="block text-[11px] text-slate-500 truncate">{{ $usaha?->nama_usaha ?? ($isAdmin ? 'Panel Admin' : 'Usaha Anda') }}</span>
            </div>
        </a>

        <button
            type="button"
            @click="mobileOpen = false"
            class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:text-[#0F172A] hover:bg-slate-100"
            aria-label="Tutup menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Menu -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
        @if ($isPemilik || $isStaf || $isAdmin)
            <div>
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Menu Utama
                </p>

                <div class="space-y-1">
                    @php $activeDash = request()->routeIs('dashboard'); @endphp
                    <a
                        href="{{ route('dashboard') }}"
                        title="Dashboard"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group relative flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeDash ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeDash ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Dashboard</span>
                    </a>

                    <!-- Treeview Invoice -->
                    @php $invoiceGroupActive = request()->routeIs('invoice.*'); @endphp
                    <div x-data="{ open: @js($invoiceGroupActive) }">
                        <button
                            type="button"
                            @click="collapsed ? (collapsed = false, open = true) : (open = !open)"
                            title="Invoice"
                            :class="collapsed ? 'lg:justify-center lg:px-2' : 'justify-between px-3'"
                            class="w-full group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $invoiceGroupActive ? 'bg-[#EFF6FF]/70 text-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ $invoiceGroupActive ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                </svg>
                                <span x-show="!collapsed" class="truncate">Invoice</span>
                            </span>
                            <svg x-show="!collapsed" class="w-4 h-4 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open && !collapsed" x-collapse class="mt-1 ml-4 pl-4 border-l border-slate-200 space-y-1">
                            @php
                                $activeBuat = request()->routeIs('invoice.buat');
                                $activeDaftar = request()->routeIs('invoice.daftar');
                                $activeBerulang = request()->routeIs('invoice.berulang');
                            @endphp
                            <a href="{{ route('invoice.buat') }}" title="Buat Invoice" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-xs font-medium {{ $activeBuat ? 'bg-[#EFF6FF] text-[#1D4ED8]' : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-100' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $activeBuat ? 'text-[#1D4ED8]' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Buat Invoice</span>
                            </a>
                            <a href="{{ route('invoice.daftar') }}" title="Daftar Invoice" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-xs font-medium {{ $activeDaftar ? 'bg-[#EFF6FF] text-[#1D4ED8]' : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-100' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $activeDaftar ? 'text-[#1D4ED8]' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                </svg>
                                <span>Daftar Invoice</span>
                            </a>
                            <a href="{{ route('invoice.berulang') }}" title="Invoice Berulang" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-xs font-medium {{ $activeBerulang ? 'bg-[#EFF6FF] text-[#1D4ED8]' : 'text-slate-600 hover:text-[#0F172A] hover:bg-slate-100' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $activeBerulang ? 'text-[#1D4ED8]' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Invoice Berulang</span>
                            </a>
                        </div>
                    </div>

                    @php $activePenawaran = request()->routeIs('penawaran.*'); @endphp
                    <a
                        href="{{ route('penawaran.daftar') }}"
                        title="Penawaran Harga"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group relative flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activePenawaran ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activePenawaran ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Penawaran Harga</span>
                    </a>

                    @php $activeSuratJalan = request()->routeIs('surat-jalan.*'); @endphp
                    <a
                        href="{{ route('surat-jalan.daftar') }}"
                        title="Surat Jalan"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group relative flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeSuratJalan ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeSuratJalan ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Surat Jalan</span>
                    </a>

                    @php $activePengeluaran = request()->routeIs('pengeluaran.*'); @endphp
                    <a
                        href="{{ route('pengeluaran.index') }}"
                        title="Pengeluaran"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group relative flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activePengeluaran ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activePengeluaran ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Pengeluaran</span>
                    </a>

                    @php $activeProduk = request()->routeIs('produk.*'); @endphp
                    <a
                        href="{{ route('produk.index') }}"
                        title="Produk &amp; Jasa"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeProduk ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeProduk ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Produk &amp; Jasa</span>
                    </a>

                    @php $activeKlien = request()->routeIs('klien.*'); @endphp
                    <a
                        href="{{ route('klien.index') }}"
                        title="Klien"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeKlien ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeKlien ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Klien</span>
                    </a>
                </div>
            </div>

            <div>
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Pengaturan
                </p>
                <div class="space-y-1">
                    @if (! $isStaf)
                        @php $activePengaturan = request()->routeIs('pengaturan.usaha'); @endphp
                        <a
                            href="{{ route('pengaturan.usaha') }}"
                            title="Pengaturan Usaha"
                            :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                            class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activePengaturan ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                        >
                            <svg class="w-5 h-5 shrink-0 {{ $activePengaturan ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span x-show="!collapsed" class="truncate">Pengaturan Usaha</span>
                        </a>
                    @endif

                    @php $activeAkun = request()->routeIs('pengaturan.akun'); @endphp
                    <a
                        href="{{ route('pengaturan.akun') }}"
                        title="Profil Akun"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAkun ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAkun ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Profil Akun</span>
                    </a>
                </div>
            </div>
        @endif

        @if ($isAdmin)
            <div>
                <p x-show="!collapsed" class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Administrasi
                </p>
                <div class="space-y-1">
                    @php
                        $activeAdminPanel = request()->routeIs('admin.panel');
                        $activeAdminAudit = request()->routeIs('admin.audit');
                        $activeAdminSistem = request()->routeIs('admin.sistem');
                        $activeAdminVisitor = request()->routeIs('admin.visitor');
                        $activeAdminBanIp = request()->routeIs('admin.ban-ip');
                        $activeAdminWeb = request()->routeIs('admin.pengaturan-website');
                    @endphp
                    <a
                        href="{{ route('admin.panel') }}"
                        title="Kelola Pengguna"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminPanel ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminPanel ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Kelola Pengguna</span>
                    </a>
                    <a
                        href="{{ route('admin.audit') }}"
                        title="Log &amp; Admin"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminAudit ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminAudit ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Log &amp; Admin</span>
                    </a>
                    <a
                        href="{{ route('admin.sistem') }}"
                        title="Sistem &amp; Banner"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminSistem ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminSistem ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Sistem &amp; Banner</span>
                    </a>
                    <a
                        href="{{ route('admin.visitor') }}"
                        title="Log Pengunjung"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminVisitor ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminVisitor ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Log Pengunjung</span>
                    </a>
                    <a
                        href="{{ route('admin.ban-ip') }}"
                        title="IP Terblokir"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminBanIp ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminBanIp ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">IP Terblokir</span>
                    </a>
                    <a
                        href="{{ route('admin.pengaturan-website') }}"
                        title="Pengaturan Website"
                        :class="collapsed ? 'lg:justify-center lg:px-2' : 'px-3'"
                        class="group flex items-center gap-3 py-2.5 rounded-[10px] text-sm font-medium transition-colors {{ $activeAdminWeb ? 'bg-[#EFF6FF] text-[#1D4ED8] border-l-2 border-[#1D4ED8]' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $activeAdminWeb ? 'text-[#1D4ED8]' : 'text-slate-400 group-hover:text-[#1D4ED8]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                        </svg>
                        <span x-show="!collapsed" class="truncate">Pengaturan Website</span>
                    </a>
                </div>
            </div>
        @endif
    </nav>
</aside>
