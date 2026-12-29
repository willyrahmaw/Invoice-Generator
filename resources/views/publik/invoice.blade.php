@php
    use Illuminate\Support\Str;

    $usahaData = $invoice->snapshot_usaha ?? [
        'nama_usaha' => $invoice->usaha->nama_usaha,
        'nama_pemilik' => $invoice->usaha->user?->name,
        'alamat' => $invoice->usaha->alamat,
        'telepon' => $invoice->usaha->telepon,
        'email' => $invoice->usaha->email,
        'logo_path' => $invoice->usaha->logo_path,
        'stempel_path' => $invoice->usaha->stempel_path,
    ];
    $stempelPath = $invoice->stempel_path ?? ($usahaData['stempel_path'] ?? $invoice->usaha->stempel_path);

    $klienData = $invoice->snapshot_klien ?? ($invoice->klien ? [
        'nama' => $invoice->klien->nama,
        'perusahaan' => $invoice->klien->perusahaan,
        'email' => $invoice->klien->email,
        'telepon' => $invoice->klien->telepon,
        'alamat' => $invoice->klien->alamat,
        'logo_path' => $invoice->klien->logo_path,
    ] : []);

    $rekeningData = $invoice->snapshot_rekening ?? [
        'nama_bank' => $invoice->usaha->nama_bank,
        'no_rekening' => $invoice->usaha->no_rekening,
        'atas_nama_rekening' => $invoice->usaha->atas_nama_rekening,
        'qris_path' => $invoice->usaha->qris_path,
    ];
    $qrisPath = $rekeningData['qris_path'] ?? $invoice->usaha->qris_path;

    $tpl = $invoice->konfigurasiTemplate();
    $tataLetak = $tpl['tata_letak'];
    $namaPemilik = $usahaData['nama_pemilik'] ?? ($invoice->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalTtd = $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
@endphp

@component('layouts.publik', ['title' => 'Invoice ' . $invoice->nomor_invoice])
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="text-sm font-semibold text-slate-600">Status:</span>
            <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($invoice->status === \App\Enums\StatusInvoice::Lunas)
                <x-ui.button :href="route('publik.invoice.kuitansi', $invoice->token_publik)" variant="secondary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Unduh Kuitansi
                </x-ui.button>
            @endif
            <x-ui.button :href="route('publik.invoice.pdf', $invoice->token_publik)">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Unduh PDF
            </x-ui.button>
        </div>
    </div>

    <div class="bg-white rounded-[12px] border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        @if ($tataLetak === 'modern-split')
            <!-- GAYA 1: MODERN SPLIT BANNER (Top Split Banner + Total Pill Bar) -->
            <div class="grid grid-cols-1 sm:grid-cols-12 items-center border-b border-slate-200/60">
                <div class="sm:col-span-7 p-6 sm:p-8 text-white" style="background-color: {{ $tpl['utama'] }};">
                    <div class="flex items-center gap-3.5">
                        @if (! empty($usahaData['logo_path']))
                            <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain bg-white rounded-[8px] p-1 shrink-0">
                        @endif
                        <div>
                            <h1 class="text-xl font-bold">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                            @if (! empty($usahaData['alamat'])) <p class="text-xs opacity-85 mt-0.5">{{ $usahaData['alamat'] }}</p> @endif
                        </div>
                    </div>
                </div>
                <div class="sm:col-span-5 p-6 sm:p-8 text-right bg-white">
                    <p class="text-3xl font-bold tracking-tight" style="color: {{ $tpl['utama'] }};">Invoice</p>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 mb-1">Tagihan Kepada:</p>
                        <div class="flex items-start gap-2.5">
                            @if (! empty($klienData['logo_path']))
                                <img src="{{ asset('storage/' . $klienData['logo_path']) }}" alt="Logo Klien" class="w-10 h-10 rounded-[6px] object-contain border border-slate-200 p-0.5 shrink-0">
                            @endif
                            <div>
                                <p class="font-bold text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien' }}</p>
                                @if (! empty($klienData['perusahaan'])) <p class="text-xs text-slate-600">{{ $klienData['perusahaan'] }}</p> @endif
                                @if (! empty($klienData['alamat'])) <p class="text-xs text-slate-500 mt-0.5">{{ $klienData['alamat'] }}</p> @endif
                            </div>
                        </div>
                    </div>
                    <div class="sm:text-right text-xs space-y-1">
                        <p><span class="text-slate-500">No. Invoice:</span> <strong class="ml-2 tabular-nums">{{ $invoice->nomor_invoice }}</strong></p>
                        <p><span class="text-slate-500">Tanggal Terbit:</span> <strong class="ml-2">{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                        <p><span class="text-slate-500">Jatuh Tempo:</span> <strong class="ml-2">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @elseif ($tataLetak === 'kreatif-kartu')
            <!-- GAYA 2: KLEDO STYLE (Header Tabel Pill + Kotak Metadata + Tagihan Kepada di Bawah Tabel) -->
            <div class="p-6 sm:p-10 space-y-7">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6">
                    <div>
                        @if (! empty($usahaData['logo_path']))
                            <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain mb-2">
                        @endif
                        <h1 class="text-lg font-bold text-[#0F172A]">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                        @if (! empty($usahaData['alamat'])) <p class="text-xs text-slate-500 mt-0.5">{{ $usahaData['alamat'] }}</p> @endif
                    </div>

                    <div class="sm:w-64">
                        <p class="text-2xl font-extrabold tracking-wider text-right mb-2 text-[#0F172A]">INVOICE</p>
                        <table class="w-full text-xs border border-slate-300">
                            <tr class="border-b border-slate-300">
                                <td class="px-3 py-1.5 text-slate-600 border-r border-slate-300">Invoice</td>
                                <td class="px-3 py-1.5 text-right font-semibold tabular-nums">{{ $invoice->nomor_invoice }}</td>
                            </tr>
                            <tr class="border-b border-slate-300">
                                <td class="px-3 py-1.5 text-slate-600 border-r border-slate-300">Tanggal</td>
                                <td class="px-3 py-1.5 text-right font-medium">{{ $invoice->tanggal_terbit?->translatedFormat('d/m/Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-1.5 text-slate-600 border-r border-slate-300">Jatuh Tempo</td>
                                <td class="px-3 py-1.5 text-right font-medium">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d/m/Y') ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @elseif ($tataLetak === 'korporat-grid')
            <!-- GAYA 3: BENGKEL / KORPORAT FORMAL (Garis Tegas + Tabel Berkotak + Dual TTD) -->
            <div class="h-2 w-full" style="background-color: {{ $tpl['utama'] }};"></div>
            <div class="p-6 sm:p-10 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-5 border-b-2" style="border-color: {{ $tpl['utama'] }};">
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-14 object-contain shrink-0">
                    @endif
                    <div>
                        <h1 class="text-xl font-extrabold uppercase tracking-tight text-[#0F172A]">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                        @if (! empty($usahaData['alamat'])) <p class="text-xs text-slate-600 mt-0.5">{{ $usahaData['alamat'] }}</p> @endif
                        @if (! empty($usahaData['telepon']) || ! empty($usahaData['email']))
                            <p class="text-xs text-slate-500 mt-0.5">{{ collect([$usahaData['telepon'] ?? null, $usahaData['email'] ?? null])->filter()->implode(' • ') }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <p class="text-2xl font-extrabold tracking-wide uppercase" style="color: {{ $tpl['utama'] }};">INVOICE</p>
                    <div class="flex gap-6 text-xs">
                        <div>
                            <p class="text-slate-500 uppercase font-semibold">No. Invoice</p>
                            <p class="font-bold text-[#0F172A] tabular-nums mt-0.5">{{ $invoice->nomor_invoice }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500 uppercase font-semibold">Tanggal</p>
                            <p class="font-bold text-[#0F172A] mt-0.5">{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-slate-500 uppercase font-semibold">Jatuh Tempo</p>
                            <p class="font-bold text-[#0F172A] mt-0.5">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50 p-3.5 rounded-[8px] border border-slate-200">
                    <div>
                        <span class="text-slate-500">Nama Klien:</span>
                        <strong class="text-[#0F172A] ml-1">{{ $klienData['nama'] ?? 'Klien' }}</strong>
                        @if (! empty($klienData['perusahaan'])) <span class="text-slate-600">({{ $klienData['perusahaan'] }})</span> @endif
                    </div>
                    <div>
                        <span class="text-slate-500">Telepon / Alamat:</span>
                        <span class="text-[#0F172A] ml-1">{{ collect([$klienData['telepon'] ?? null, $klienData['alamat'] ?? null])->filter()->implode(' • ') ?: '-' }}</span>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @elseif ($tataLetak === 'eksekutif')
            <!-- LAYOUT: EKSEKUTIF -->
            <div class="p-6 sm:p-10 space-y-7">
                <div class="text-center p-6 rounded-[10px] border-b" style="background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-color: {{ $tpl['aksen'] }};">
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain mx-auto mb-3">
                    @endif
                    <p class="text-xs font-bold uppercase tracking-[0.3em] mb-1" style="color: {{ $tpl['aksen'] }};">INVOICE</p>
                    <h1 class="text-xl font-bold">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                    @if (! empty($usahaData['alamat'])) <p class="text-xs opacity-80 mt-1">{{ $usahaData['alamat'] }}</p> @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-3.5 rounded-[10px] bg-slate-50 border border-slate-200/80">
                        <p class="font-semibold uppercase tracking-wider text-slate-500 mb-1">Nomor Invoice</p>
                        <p class="font-bold text-sm text-[#0F172A] tabular-nums">{{ $invoice->nomor_invoice }}</p>
                    </div>
                    <div class="p-3.5 rounded-[10px] bg-slate-50 border border-slate-200/80">
                        <p class="font-semibold uppercase tracking-wider text-slate-500 mb-1">Kepada</p>
                        <p class="font-bold text-sm text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien' }}</p>
                        @if (! empty($klienData['perusahaan'])) <p class="text-slate-600">{{ $klienData['perusahaan'] }}</p> @endif
                    </div>
                    <div class="p-3.5 rounded-[10px] bg-slate-50 border border-slate-200/80 sm:text-right">
                        <p class="font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal</p>
                        <p>Terbit: <strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                        <p>Tempo: <strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @elseif ($tataLetak === 'minimalis')
            <!-- LAYOUT: MINIMALIS -->
            <div class="p-6 sm:p-10 space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b" style="border-color: {{ $tpl['aksen'] }};">
                    <div>
                        <p class="text-4xl font-light tracking-tight" style="color: {{ $tpl['utama'] }};">Invoice</p>
                        <p class="text-sm text-slate-500 tabular-nums mt-1">{{ $invoice->nomor_invoice }}</p>
                    </div>
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-10 object-contain">
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div>
                        <p class="text-slate-400 uppercase tracking-wider mb-1">Dari</p>
                        <p class="font-semibold text-[#0F172A]">{{ $usahaData['nama_usaha'] ?? '-' }}</p>
                        @if (! empty($usahaData['telepon'])) <p class="text-slate-500">{{ $usahaData['telepon'] }}</p> @endif
                    </div>
                    <div>
                        <p class="text-slate-400 uppercase tracking-wider mb-1">Kepada</p>
                        <p class="font-semibold text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien' }}</p>
                        @if (! empty($klienData['perusahaan'])) <p class="text-slate-500">{{ $klienData['perusahaan'] }}</p> @endif
                    </div>
                    <div>
                        <p class="text-slate-400 uppercase tracking-wider mb-1">Tanggal Terbit</p>
                        <p class="font-semibold text-[#0F172A]">{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 uppercase tracking-wider mb-1">Jatuh Tempo</p>
                        <p class="font-semibold text-[#0F172A]">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</p>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @else
            <!-- LAYOUT: KLASIK -->
            <div class="p-6 sm:p-10 space-y-8">
                <div
                    class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6 p-5 rounded-[10px] border-b"
                    style="background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-color: {{ $tpl['aksen'] }}; border-top: 4px solid {{ $tpl['utama'] }};"
                >
                    <div>
                        @if (! empty($usahaData['logo_path']))
                            <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain mb-3">
                        @endif
                        <h1 class="text-xl font-bold">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                        @if (! empty($usahaData['alamat'])) <p class="text-sm opacity-80 mt-1 whitespace-pre-line">{{ $usahaData['alamat'] }}</p> @endif
                    </div>
                    <div class="sm:text-right">
                        <p class="text-xs font-bold uppercase tracking-widest" style="color: {{ $tpl['utama'] }};">INVOICE</p>
                        <p class="text-lg font-bold tabular-nums mt-1">{{ $invoice->nomor_invoice }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Tagihan Kepada</p>
                        <div class="flex items-start gap-3">
                            @if (! empty($klienData['logo_path']))
                                <img src="{{ asset('storage/' . $klienData['logo_path']) }}" alt="Logo Klien" class="w-11 h-11 rounded-[8px] object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                            @endif
                            <div>
                                <p class="font-semibold text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien tidak diketahui' }}</p>
                                @if (! empty($klienData['perusahaan'])) <p class="text-slate-600">{{ $klienData['perusahaan'] }}</p> @endif
                                @if (! empty($klienData['alamat'])) <p class="text-slate-500 text-xs mt-1 whitespace-pre-line">{{ $klienData['alamat'] }}</p> @endif
                            </div>
                        </div>
                    </div>
                    <div class="sm:text-right space-y-1.5">
                        <p><span class="text-slate-500">Tanggal Terbit:</span> <strong class="ml-1">{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                        <p><span class="text-slate-500">Jatuh Tempo:</span> <strong class="ml-1">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></p>
                    </div>
                </div>

                @include('publik.partials.tabel-dan-ringkasan')
            </div>
        @endif

        @if ($invoice->status === \App\Enums\StatusInvoice::BelumDibayar)
            <div class="px-6 sm:px-10 pb-8 border-t border-slate-200/80 pt-6 space-y-3 bg-slate-50/40">
                <h2 class="text-sm font-bold text-[#0F172A]">Sudah Transfer? Unggah Bukti Pembayaran</h2>
                @if (session('bukti_sukses'))
                    <div class="p-3 rounded-[10px] bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">{{ session('bukti_sukses') }}</div>
                @endif
                @if ($invoice->bukti_transfer_path)
                    <div class="p-3 rounded-[10px] bg-white border border-slate-200 flex items-center gap-3">
                        <img src="{{ asset('storage/' . $invoice->bukti_transfer_path) }}" alt="Bukti transfer" class="h-16 rounded-[6px] border border-slate-200 object-contain">
                        <div class="text-xs text-slate-600">
                            <p class="font-semibold text-[#0F172A]">Bukti transfer sudah diunggah</p>
                            <p>Menunggu verifikasi dari pemilik usaha.</p>
                        </div>
                    </div>
                @endif
                <form method="POST" action="{{ route('publik.invoice.bukti', $invoice->token_publik) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <input type="file" name="bukti_transfer" accept="image/png,image/jpeg" required class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-white file:border file:border-slate-300 file:text-[#0F172A]">
                            @error('bukti_transfer') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <input type="text" name="catatan_transfer" placeholder="Catatan transfer (opsional)" class="w-full rounded-[10px] border border-slate-300 bg-white px-3 py-2 text-xs text-[#0F172A]">
                    </div>
                    <x-ui.button type="submit" size="sm" variant="secondary">Kirim Bukti Transfer</x-ui.button>
                </form>
            </div>
        @endif
    </div>
@endcomponent
