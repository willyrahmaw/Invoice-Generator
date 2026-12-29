@props([
    'jumlahTerlambat' => 0,
    'jumlahBuktiTransfer' => 0,
])

@php
    $user = auth()->user();
    $totalNotifikasi = $jumlahTerlambat + $jumlahBuktiTransfer;
    $daftarUsaha = $user ? $user->usahas()->get() : collect();
    $usahaAktif = $user?->usaha;
@endphp

<header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between gap-4">
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <!-- Tombol Sidebar Mobile -->
        <button
            type="button"
            @click="mobileOpen = true"
            class="lg:hidden p-2 rounded-[10px] text-slate-600 hover:text-[#0F172A] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
            aria-label="Buka menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Tombol Ciutkan Sidebar Desktop -->
        <button
            type="button"
            @click="collapsed = !collapsed"
            class="hidden lg:inline-flex p-2 rounded-[10px] text-slate-600 hover:text-[#0F172A] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
            title="Ciutkan atau bentangkan sidebar"
            aria-label="Ciutkan atau bentangkan sidebar"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16" />
            </svg>
        </button>

        <!-- Switcher Usaha (Multi-Usaha untuk Pemilik, Badge Usaha untuk Staf) -->
        @if ($usahaAktif && $user?->isStaf())
            <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-[10px] border border-slate-200 bg-slate-50 text-xs sm:text-sm font-semibold text-[#0F172A] max-w-[210px] sm:max-w-[260px]">
                <span class="w-5 h-5 rounded bg-[#1D4ED8] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($usahaAktif->nama_usaha, 0, 1)) }}
                </span>
                <span class="truncate">{{ $usahaAktif->nama_usaha }}</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 shrink-0">Staf</span>
            </div>
        @elseif ($usahaAktif)
            <div x-data="{ openUsaha: false, cariUsaha: '' }" class="relative">
                <button
                    type="button"
                    @click="openUsaha = !openUsaha"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-[10px] border border-slate-200 bg-slate-50/70 hover:bg-slate-100 text-xs sm:text-sm font-semibold text-[#0F172A] transition-colors cursor-pointer max-w-[210px] sm:max-w-[260px]"
                    title="Ganti usaha aktif"
                >
                    @if ($usahaAktif->logo_path)
                        <img src="{{ asset('storage/' . $usahaAktif->logo_path) }}" alt="Logo" class="w-5 h-5 rounded object-contain bg-white border border-slate-200 shrink-0">
                    @else
                        <span class="w-5 h-5 rounded bg-[#1D4ED8] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($usahaAktif->nama_usaha, 0, 1)) }}
                        </span>
                    @endif
                    <span class="truncate">{{ $usahaAktif->nama_usaha }}</span>
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                    </svg>
                </button>

                <div
                    x-show="openUsaha"
                    x-cloak
                    @click.outside="openUsaha = false"
                    x-transition
                    class="absolute left-0 mt-2 w-72 bg-white rounded-[12px] border border-slate-200 shadow-lg p-2 z-50 space-y-1.5"
                >
                    <p class="px-2 pt-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Usaha Anda ({{ $daftarUsaha->count() }})
                    </p>
                    @if ($daftarUsaha->count() > 4)
                        <div class="px-1">
                            <input
                                type="text"
                                x-model="cariUsaha"
                                placeholder="Cari usaha..."
                                class="w-full rounded-[8px] border border-slate-200 px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#1D4ED8]"
                            >
                        </div>
                    @endif
                    <div class="max-h-56 overflow-y-auto space-y-1">
                        @foreach ($daftarUsaha as $u)
                            <form
                                method="POST"
                                action="{{ route('usaha.ganti', $u) }}"
                                x-show="!cariUsaha || @js(strtolower($u->nama_usaha)).includes(cariUsaha.toLowerCase())"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-[8px] text-left text-xs transition-colors cursor-pointer {{ $u->id === $usahaAktif->id ? 'bg-[#EFF6FF] text-[#1D4ED8] font-semibold' : 'text-slate-700 hover:bg-slate-100' }}"
                                >
                                    <span class="truncate">{{ $u->nama_usaha }}</span>
                                    @if ($u->id === $usahaAktif->id)
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-100 text-[#1D4ED8]">Aktif</span>
                                    @endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                    <div class="pt-1.5 border-t border-slate-100">
                        <a
                            href="{{ route('pengaturan.usaha', ['tab' => 'usaha']) }}"
                            class="flex items-center justify-center gap-1.5 w-full px-2.5 py-1.5 rounded-[8px] text-xs font-semibold text-[#1D4ED8] hover:bg-[#EFF6FF] transition-colors"
                        >
                            + Kelola / Tambah Usaha
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <!-- Notifikasi Invoice Terlambat & Bukti Transfer -->
        @if ($user?->usaha !== null)
            <div x-data="{ open: false }" class="relative">
                <button
                    type="button"
                    @click="open = !open"
                    class="relative p-2 rounded-[10px] text-slate-600 hover:text-[#0F172A] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
                    aria-label="Notifikasi invoice terlambat"
                    title="Invoice terlambat"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if ($totalNotifikasi > 0)
                        <span class="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                            {{ $totalNotifikasi }}
                        </span>
                    @endif
                </button>

                <div
                    x-show="open"
                    x-cloak
                    @click.outside="open = false"
                    x-transition
                    class="absolute right-0 mt-2 w-80 bg-white rounded-[12px] border border-slate-200 shadow-lg p-3 z-40 space-y-2"
                >
                    <p class="px-2 pt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Notifikasi</p>
                    @if ($jumlahTerlambat > 0)
                        <a
                            href="{{ route('invoice.daftar', ['status' => 'terlambat']) }}"
                            class="flex items-start gap-2.5 p-2.5 rounded-[10px] bg-rose-50/70 hover:bg-rose-50 border border-rose-200/70 transition-colors"
                        >
                            <span class="w-2 h-2 rounded-full bg-rose-600 mt-1.5 shrink-0"></span>
                            <span class="text-xs text-[#0F172A]">
                                Ada <strong class="text-rose-700 tabular-nums">{{ $jumlahTerlambat }} invoice</strong> melewati jatuh tempo. Klik untuk lihat &rarr;
                            </span>
                        </a>
                    @endif
                    @if ($jumlahBuktiTransfer > 0)
                        <a
                            href="{{ route('invoice.daftar', ['status' => 'belum_dibayar']) }}"
                            class="flex items-start gap-2.5 p-2.5 rounded-[10px] bg-emerald-50/70 hover:bg-emerald-50 border border-emerald-200/70 transition-colors"
                        >
                            <span class="w-2 h-2 rounded-full bg-emerald-600 mt-1.5 shrink-0"></span>
                            <span class="text-xs text-[#0F172A]">
                                Ada <strong class="text-emerald-700 tabular-nums">{{ $jumlahBuktiTransfer }} bukti transfer</strong> menunggu verifikasi. Klik untuk cek &rarr;
                            </span>
                        </a>
                    @endif
                    @if ($totalNotifikasi === 0)
                        <p class="px-2 pb-1 text-sm text-slate-600">Tidak ada notifikasi baru saat ini.</p>
                    @endif
                </div>
            </div>
        @endif

        <!-- Tombol Layar Penuh -->
        <button
            type="button"
            onclick="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.()"
            class="hidden sm:inline-flex p-2 rounded-[10px] text-slate-600 hover:text-[#0F172A] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
            title="Layar penuh"
            aria-label="Layar penuh"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
            </svg>
        </button>

        <!-- Menu Pengguna -->
        <div x-data="{ open: false }" class="relative">
            <button
                type="button"
                @click="open = !open"
                class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-[10px] hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0F172A]"
            >
                <div class="w-8 h-8 rounded-full bg-[#1D4ED8] text-white text-xs font-semibold flex items-center justify-center">
                    {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                </div>
                <div class="hidden sm:block text-left">
                    <p class="text-sm font-medium text-[#0F172A] leading-tight">{{ $user?->name }}</p>
                    <p class="text-[11px] text-slate-500 leading-tight">{{ $user?->role?->label() }}</p>
                </div>
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div
                x-show="open"
                x-cloak
                @click.outside="open = false"
                x-transition
                class="absolute right-0 mt-2 w-52 bg-white rounded-[12px] border border-slate-200 shadow-lg py-2 z-40"
            >
                <div class="px-4 py-2 border-b border-slate-100">
                    <p class="text-xs font-medium text-[#0F172A] truncate">{{ $user?->name }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ $user?->email }}</p>
                </div>
                <div class="mt-1 px-2">
                    <a
                        href="{{ route('pengaturan.akun') }}"
                        class="block w-full text-left px-3 py-2 rounded-[8px] text-sm text-[#0F172A] hover:bg-slate-100 font-medium"
                    >
                        Profil Akun
                    </a>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="px-2">
                    @csrf
                    <button
                        type="submit"
                        class="w-full text-left px-3 py-2 rounded-[8px] text-sm text-rose-700 hover:bg-rose-50 font-medium cursor-pointer"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
