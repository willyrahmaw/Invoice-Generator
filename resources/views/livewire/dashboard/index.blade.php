@php
    use App\Enums\StatusInvoice;
    use Illuminate\Support\Str;

    $jam = (int) now()->format('H');
    $sapaan = match (true) {
        $jam < 11 => 'Selamat Pagi',
        $jam < 15 => 'Selamat Siang',
        $jam < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
@endphp

<div>
    <x-layout.content-header
        title="Dashboard"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Dashboard'],
        ]"
    />

    @if ($isSuperAdmin)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
            <x-ui.info-box
                label="Total Pemilik Usaha"
                :value="number_format($totalPengguna, 0, ',', '.')"
                :sublabel="$akunAktif . ' aktif • ' . $akunNonaktif . ' nonaktif'"
                :href="route('admin.panel')"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Total Usaha"
                :value="number_format($totalUsaha, 0, ',', '.')"
                :sublabel="$belumVerifikasi . ' akun belum verifikasi email'"
                tone="emerald"
                :href="route('admin.panel', ['verifikasi' => 'belum'])"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Total Invoice Terbit"
                :value="number_format($totalInvoicePlatform, 0, ',', '.')"
                tone="amber"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Akun Nonaktif"
                :value="number_format($akunNonaktif, 0, ',', '.')"
                tone="rose"
                :href="route('admin.panel', ['status' => 'nonaktif'])"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
            <div class="lg:col-span-8">
                <x-ui.card
                    title="Pertumbuhan Platform 12 Bulan"
                    subtitle="Pendaftaran pengguna baru dan invoice terbit per bulan"
                    :collapsible="true"
                >
                    <div class="h-72 w-full" wire:ignore>
                        <canvas id="grafik-pertumbuhan-admin"></canvas>
                    </div>
                </x-ui.card>
            </div>

            <div class="lg:col-span-4 space-y-6">
                <x-ui.card title="Funnel Aktivasi Pengguna">
                    @php
                        $baseDaftar = max(1, $funnel['daftar']);
                        $tahapFunnel = [
                            ['label' => '1. Mendaftar', 'jumlah' => $funnel['daftar']],
                            ['label' => '2. Verifikasi Email', 'jumlah' => $funnel['verifikasi']],
                            ['label' => '3. Selesai Onboarding', 'jumlah' => $funnel['onboarding']],
                            ['label' => '4. Terbitkan Invoice', 'jumlah' => $funnel['invoice_pertama']],
                        ];
                    @endphp
                    <div class="space-y-3.5">
                        @foreach ($tahapFunnel as $item)
                            @php $persen = $funnel['daftar'] > 0 ? round(($item['jumlah'] / $baseDaftar) * 100) : 0; @endphp
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-medium text-[#0F172A]">{{ $item['label'] }}</span>
                                    <span class="text-slate-600 tabular-nums">{{ $item['jumlah'] }} ({{ $persen }}%)</span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-[#1D4ED8] rounded-full transition-all duration-500" style="width: {{ $persen }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                <x-ui.card title="5 Usaha Paling Aktif" subtitle="Berdasarkan jumlah invoice terbit" :padding="false">
                    @if ($topUsaha->isEmpty())
                        <p class="p-5 text-sm text-slate-500">Belum ada data usaha.</p>
                    @else
                        <div class="divide-y divide-slate-200/80">
                            @foreach ($topUsaha as $usahaItem)
                                <div class="px-5 py-3 flex items-center justify-between text-sm">
                                    <span class="font-medium text-[#0F172A] truncate pr-3">{{ $usahaItem->nama_usaha }}</span>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-[#EFF6FF] text-[#1D4ED8] tabular-nums shrink-0">
                                        {{ $usahaItem->invoice_terbit_count }} invoice
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            </div>
        </div>

        <x-ui.card title="Panel Super Admin">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <p class="text-sm text-slate-600">
                    Kelola daftar pemilik usaha, cari pengguna, ekspor CSV, dan pantau log aktivitas serta kesehatan sistem.
                </p>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <x-ui.button :href="route('invoice.buat')">
                        Buat Invoice Saya
                    </x-ui.button>
                    <x-ui.button :href="route('admin.panel')" variant="secondary">
                        Kelola Pengguna
                    </x-ui.button>
                    <x-ui.button :href="route('admin.sistem')" variant="secondary">
                        Sistem &amp; Banner
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    window.initGrafikPertumbuhanAdmin?.(
                        'grafik-pertumbuhan-admin',
                        @js($labelBulanAdmin),
                        @js($dataPenggunaBaru),
                        @js($dataInvoiceTerbit)
                    );
                });
            </script>
        @endpush
    @else
        <!-- Sapaan Dinamis & Ilustrasi 3D -->
        <div class="bg-white rounded-[16px] border border-slate-200 border-t-[3px] border-t-[#1D4ED8] shadow-[0_4px_14px_rgba(29,78,216,0.06)] p-5 sm:p-6 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-6 overflow-hidden">
            <div class="space-y-3 flex-1 min-w-0">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EFF6FF] border border-blue-200/80 text-xs font-semibold text-[#1D4ED8]">
                    <span class="w-2 h-2 rounded-full bg-[#1D4ED8] animate-pulse"></span>
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>

                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">
                        {{ $sapaan }}, {{ auth()->user()->name }}!
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                        Kelola tagihan <strong class="text-[#0F172A]">{{ $usaha?->nama_usaha }}</strong> dengan cepat.
                        @if ($ringkasan['terlambat_jumlah'] > 0)
                            Ada <strong class="text-rose-700 tabular-nums">{{ $ringkasan['terlambat_jumlah'] }} invoice terlambat</strong> yang perlu diingatkan.
                        @else
                            Semua tagihan berjalan rapi tanpa keterlambatan.
                        @endif
                    </p>
                </div>

                <!-- Rasio Pelunasan -->
                <div class="max-w-xs space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-600">Rasio Pelunasan</span>
                        <span class="font-bold text-[#1D4ED8] tabular-nums">{{ $rasioLunas }}%</span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-[#1D4ED8] rounded-full transition-all duration-500" style="width: {{ $rasioLunas }}%"></div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <x-ui.button :href="route('invoice.buat')" size="sm">
                        + Buat Invoice Baru
                    </x-ui.button>
                    <x-ui.button :href="route('klien.index')" variant="secondary" size="sm">
                        Kelola Klien
                    </x-ui.button>
                    <x-ui.button :href="route('invoice.daftar')" variant="secondary" size="sm">
                        Semua Invoice
                    </x-ui.button>
                </div>
            </div>

            <div class="shrink-0 flex justify-center md:justify-end">
                <img
                    src="{{ asset('images/hero-3d-invoice.jpg') }}"
                    alt="Ilustrasi 3D Invoice"
                    class="w-36 sm:w-44 h-auto object-contain rounded-[12px] mix-blend-multiply select-none"
                >
            </div>
        </div>

        <!-- 4 Info Box Interaktif (Klik untuk langsung filter Daftar Invoice) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
            <x-ui.info-box
                label="Lunas"
                :value="Str::rupiah($ringkasan['lunas_nominal'])"
                :sublabel="$ringkasan['lunas_jumlah'] . ' invoice • Klik untuk lihat'"
                tone="emerald"
                :href="route('invoice.daftar', ['status' => 'lunas'])"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Belum Dibayar"
                :value="Str::rupiah($ringkasan['belum_dibayar_nominal'])"
                :sublabel="$ringkasan['belum_dibayar_jumlah'] . ' invoice (belum jatuh tempo)'"
                tone="amber"
                :href="route('invoice.daftar', ['status' => 'belum_dibayar'])"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Terlambat"
                :value="Str::rupiah($ringkasan['terlambat_nominal'])"
                :sublabel="$ringkasan['terlambat_jumlah'] . ' invoice • Perlu pengingat'"
                tone="rose"
                :href="route('invoice.daftar', ['status' => 'terlambat'])"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>

            <x-ui.info-box
                label="Total Invoice Terbit"
                :value="number_format($ringkasan['total_terbit_jumlah'], 0, ',', '.') . ' Invoice'"
                :sublabel="'Senilai ' . Str::rupiah($ringkasan['total_terbit_nominal'])"
                tone="navy"
                :href="route('invoice.daftar')"
            >
                <x-slot:icon>
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                </x-slot:icon>
            </x-ui.info-box>
        </div>

        <!-- Ringkasan Arus Kas & Estimasi Laba Bersih Bulan Ini -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-[10px] border border-slate-200/90 px-4 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">Pemasukan ({{ now()->translatedFormat('M Y') }})</p>
                    <p class="text-base font-bold text-[#1D4ED8] tabular-nums mt-0.5">{{ Str::rupiah($ringkasan['pemasukan_bulan_ini'] ?? 0) }}</p>
                </div>
                <span class="w-2.5 h-2.5 rounded-full bg-[#1D4ED8]"></span>
            </div>
            <a href="{{ route('pengeluaran.index') }}" class="bg-white rounded-[10px] border border-slate-200/90 hover:border-rose-300 px-4 py-3.5 flex items-center justify-between gap-3 transition-colors">
                <div>
                    <p class="text-xs font-medium text-slate-500">Pengeluaran ({{ now()->translatedFormat('M Y') }})</p>
                    <p class="text-base font-bold text-rose-600 tabular-nums mt-0.5">{{ Str::rupiah($ringkasan['pengeluaran_bulan_ini'] ?? 0) }}</p>
                </div>
                <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>
            </a>
            @php $labaBulanIni = $ringkasan['laba_bersih_bulan_ini'] ?? 0; @endphp
            <div class="bg-white rounded-[10px] border border-slate-200/90 px-4 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">Estimasi Laba Bersih ({{ now()->translatedFormat('M Y') }})</p>
                    <p class="text-base font-bold tabular-nums mt-0.5 {{ $labaBulanIni >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $labaBulanIni < 0 ? '- ' . Str::rupiah(abs($labaBulanIni)) : Str::rupiah($labaBulanIni) }}
                    </p>
                </div>
                <span class="w-2.5 h-2.5 rounded-full {{ $labaBulanIni >= 0 ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
            </div>
        </div>

        <!-- Grafik Pemasukan vs Pengeluaran Interaktif -->
        <div class="mb-6">
            <x-ui.card
                title="Grafik Pemasukan vs Pengeluaran"
                subtitle="Perbandingan invoice lunas (berdasarkan tanggal bayar) dan catatan pengeluaran"
                :collapsible="true"
                :maximizable="true"
            >
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <div class="inline-flex rounded-[8px] border border-slate-200 bg-slate-50 p-0.5 text-xs">
                            <button
                                type="button"
                                wire:click="setRentangGrafik('6_bulan')"
                                class="px-2.5 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $rentangGrafik === '6_bulan' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                            >
                                6 Bln
                            </button>
                            <button
                                type="button"
                                wire:click="setRentangGrafik('12_bulan')"
                                class="px-2.5 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $rentangGrafik === '12_bulan' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                            >
                                12 Bln
                            </button>
                            <button
                                type="button"
                                wire:click="setRentangGrafik('tahun_ini')"
                                class="px-2.5 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $rentangGrafik === 'tahun_ini' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                            >
                                Tahun Ini
                            </button>
                        </div>

                        <div class="inline-flex rounded-[8px] border border-slate-200 bg-slate-50 p-0.5 text-xs">
                            <button
                                type="button"
                                wire:click="setTipeGrafik('bar')"
                                class="px-2 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $tipeGrafik === 'bar' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                                title="Grafik Batang"
                            >
                                Batang
                            </button>
                            <button
                                type="button"
                                wire:click="setTipeGrafik('line')"
                                class="px-2 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $tipeGrafik === 'line' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                                title="Grafik Garis"
                            >
                                Garis
                            </button>
                        </div>
                    </div>
                </x-slot:actions>

                <div class="h-72 w-full" wire:ignore>
                    <canvas id="grafik-pemasukan-12-bulan"></canvas>
                </div>
            </x-ui.card>
        </div>

        <!-- Invoice Terbaru / Perlu Tindakan -->
        <x-ui.card
            title="Aktivitas Invoice"
            subtitle="Pantau dan selesaikan tagihan langsung dari sini"
            :padding="false"
            :collapsible="true"
        >
            <x-slot:actions>
                <div class="inline-flex rounded-[8px] border border-slate-200 bg-slate-50 p-0.5 text-xs">
                    <button
                        type="button"
                        wire:click="$set('tabInvoice', 'terbaru')"
                        class="px-2.5 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $tabInvoice === 'terbaru' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                    >
                        5 Terbaru
                    </button>
                    <button
                        type="button"
                        wire:click="$set('tabInvoice', 'perlu_tindakan')"
                        class="px-2.5 py-1 rounded-[6px] font-medium cursor-pointer transition-colors {{ $tabInvoice === 'perlu_tindakan' ? 'bg-white text-[#1D4ED8] shadow-xs' : 'text-slate-600 hover:text-[#0F172A]' }}"
                    >
                        Perlu Tindakan
                    </button>
                </div>
            </x-slot:actions>

            @if ($invoiceTerbaru->isEmpty())
                <x-ui.empty-state
                    title="{{ $tabInvoice === 'perlu_tindakan' ? 'Semua tagihan sudah beres' : 'Belum ada invoice' }}"
                    description="{{ $tabInvoice === 'perlu_tindakan' ? 'Tidak ada invoice yang menunggu pembayaran saat ini.' : 'Buat invoice pertama Anda untuk mulai mencatat tagihan dan memantau pembayaran.' }}"
                >
                    <x-slot:action>
                        <x-ui.button :href="route('invoice.buat')" size="sm">
                            + Buat Invoice
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Nomor</th>
                        <th class="px-5 py-3.5">Klien</th>
                        <th class="px-5 py-3.5">Jatuh Tempo</th>
                        <th class="px-5 py-3.5 text-right">Total</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi Cepat</th>
                    </x-slot:head>

                    @foreach ($invoiceTerbaru as $invoice)
                        <tr wire:key="dash-inv-{{ $invoice->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-[#0F172A] tabular-nums">
                                {{ $invoice->nomor_invoice ?? 'Draf' }}
                            </td>
                            <td class="px-5 py-3.5">
                                {{ $invoice->namaKlienTampil() }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-[#0F172A] tabular-nums">
                                {{ Str::rupiah($invoice->total) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2.5 text-xs font-medium">
                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button
                                            type="button"
                                            wire:click="tandaiLunasCepat({{ $invoice->id }})"
                                            class="text-emerald-700 hover:underline cursor-pointer"
                                        >
                                            Tandai Lunas
                                        </button>
                                    @endif
                                    @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                        <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#1D4ED8] hover:underline">Edit</a>
                                    @endif
                                    <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-600 hover:underline">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($invoiceTerbaru as $invoice)
                            <div wire:key="dash-mob-{{ $invoice->id }}" class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-sm text-[#0F172A] tabular-nums">
                                        {{ $invoice->nomor_invoice ?? 'Draf' }}
                                    </span>
                                    <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                                </div>
                                <p class="text-sm text-slate-700">{{ $invoice->namaKlienTampil() }}</p>
                                <div class="flex items-center justify-between text-xs text-slate-500">
                                    <span>Jatuh tempo: {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</span>
                                    <span class="font-bold text-sm text-[#0F172A] tabular-nums">{{ Str::rupiah($invoice->total) }}</span>
                                </div>
                                <div class="flex gap-3 pt-1 border-t border-slate-100 text-xs font-medium">
                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button type="button" wire:click="tandaiLunasCepat({{ $invoice->id }})" class="text-emerald-700">Tandai Lunas</button>
                                    @endif
                                    @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                        <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#1D4ED8]">Edit</a>
                                    @endif
                                    <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-600">PDF</a>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>
            @endif
        </x-ui.card>

        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    window.initGrafikPemasukan?.(
                        'grafik-pemasukan-12-bulan',
                        @js($labelBulan),
                        @js($dataPemasukan),
                        @js($tipeGrafik),
                        @js($dataPengeluaran)
                    );
                });

                window.addEventListener('update-grafik-pemasukan', (e) => {
                    const detail = e.detail || {};
                    window.initGrafikPemasukan?.(
                        'grafik-pemasukan-12-bulan',
                        detail.labels || [],
                        detail.data || [],
                        detail.tipe || 'bar',
                        detail.dataPengeluaran || []
                    );
                });
            </script>
        @endpush
    @endif
</div>
