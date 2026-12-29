@php
    use Illuminate\Support\Str;

    $usahaData = $penawaran->snapshot_usaha ?? [
        'nama_usaha' => $penawaran->usaha->nama_usaha,
        'nama_pemilik' => $penawaran->usaha->user?->name,
        'alamat' => $penawaran->usaha->alamat,
        'telepon' => $penawaran->usaha->telepon,
        'email' => $penawaran->usaha->email,
        'logo_path' => $penawaran->usaha->logo_path,
        'stempel_path' => $penawaran->usaha->stempel_path,
    ];
    $klienData = $penawaran->snapshot_klien ?? ($penawaran->klien ? [
        'nama' => $penawaran->klien->nama,
        'perusahaan' => $penawaran->klien->perusahaan,
        'telepon' => $penawaran->klien->telepon,
        'alamat' => $penawaran->klien->alamat,
        'logo_path' => $penawaran->klien->logo_path,
    ] : []);
    $rekeningData = $penawaran->snapshot_rekening ?? [
        'nama_bank' => $penawaran->rekeningUsaha?->nama_bank ?? $penawaran->usaha->nama_bank,
        'no_rekening' => $penawaran->rekeningUsaha?->no_rekening ?? $penawaran->usaha->no_rekening,
        'atas_nama_rekening' => $penawaran->rekeningUsaha?->atas_nama_rekening ?? $penawaran->usaha->atas_nama_rekening,
        'qris_path' => $penawaran->usaha->qris_path,
    ];

    $tpl = $penawaran->konfigurasiTemplate();
    $tataLetak = $tpl['tata_letak'];
    $stempelPath = $penawaran->stempel_path ?? ($usahaData['stempel_path'] ?? $penawaran->usaha->stempel_path);
    $namaPemilik = $usahaData['nama_pemilik'] ?? ($penawaran->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalTtd = $penawaran->tanggal_penawaran?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
    $isPillHeader = $tataLetak === 'kreatif-kartu';
    $isCleanLines = in_array($tataLetak, ['modern-split', 'minimalis'], true);
@endphp

@component('layouts.publik', ['title' => 'Penawaran ' . $penawaran->nomor_penawaran])
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="text-sm font-semibold text-slate-600">Status Penawaran:</span>
            <x-ui.badge-status :tone="$penawaran->warnaBadgeStatus()" :label="$penawaran->labelStatus()" />
        </div>

        <x-ui.button :href="route('publik.penawaran.pdf', $penawaran->token_publik)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Unduh PDF Penawaran
        </x-ui.button>
    </div>

    <div class="bg-white rounded-[12px] border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        @if ($tataLetak === 'modern-split')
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
                    <p class="text-2xl sm:text-3xl font-bold tracking-tight" style="color: {{ $tpl['utama'] }};">Penawaran</p>
                </div>
            </div>
        @elseif ($tataLetak === 'korporat-grid')
            <div class="h-2 w-full" style="background-color: {{ $tpl['utama'] }};"></div>
        @elseif ($tataLetak === 'eksekutif')
            <div class="p-6 sm:p-10 pb-0">
                <div class="text-center p-6 rounded-[10px] border-b" style="background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-color: {{ $tpl['aksen'] }};">
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain mx-auto mb-3">
                    @endif
                    <p class="text-xs font-bold uppercase tracking-[0.3em] mb-1" style="color: {{ $tpl['aksen'] }};">PENAWARAN HARGA</p>
                    <h1 class="text-xl font-bold">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                    @if (! empty($usahaData['alamat'])) <p class="text-xs opacity-80 mt-1">{{ $usahaData['alamat'] }}</p> @endif
                </div>
            </div>
        @elseif ($tataLetak === 'minimalis')
            <div class="p-6 sm:p-10 pb-0">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b" style="border-color: {{ $tpl['aksen'] }};">
                    <div>
                        <p class="text-3xl sm:text-4xl font-light tracking-tight" style="color: {{ $tpl['utama'] }};">Penawaran Harga</p>
                        <p class="text-sm text-slate-500 tabular-nums mt-1">{{ $penawaran->nomor_penawaran }}</p>
                    </div>
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-10 object-contain">
                    @endif
                </div>
            </div>
        @else
            <div class="p-6 sm:p-10 pb-0">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 p-5 rounded-[10px] border-b" style="background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-color: {{ $tpl['aksen'] }}; border-top: 4px solid {{ $tpl['utama'] }};">
                    <div>
                        @if (! empty($usahaData['logo_path']))
                            <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-12 object-contain mb-2">
                        @endif
                        <h1 class="text-xl font-bold">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                        @if (! empty($usahaData['alamat'])) <p class="text-xs opacity-80 mt-0.5">{{ $usahaData['alamat'] }}</p> @endif
                    </div>
                    <div class="sm:text-right">
                        <p class="text-xs font-bold uppercase tracking-widest" style="color: {{ $tpl['utama'] }};">PENAWARAN HARGA</p>
                        <p class="text-lg font-bold tabular-nums mt-0.5">{{ $penawaran->nomor_penawaran }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="p-6 sm:p-10 space-y-6">
            @if ($tataLetak === 'korporat-grid')
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pb-5 border-b-2" style="border-color: {{ $tpl['utama'] }};">
                    @if (! empty($usahaData['logo_path']))
                        <img src="{{ asset('storage/' . $usahaData['logo_path']) }}" alt="Logo Usaha" class="h-14 object-contain shrink-0">
                    @endif
                    <div>
                        <h1 class="text-xl font-extrabold uppercase text-[#0F172A]">{{ $usahaData['nama_usaha'] ?? '-' }}</h1>
                        @if (! empty($usahaData['alamat'])) <p class="text-xs text-slate-600 mt-0.5">{{ $usahaData['alamat'] }}</p> @endif
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Kepada</p>
                    <p class="font-bold text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien' }}</p>
                    @if (! empty($klienData['perusahaan'])) <p class="text-xs text-slate-600">{{ $klienData['perusahaan'] }}</p> @endif
                    @if (! empty($klienData['alamat'])) <p class="text-xs text-slate-500 mt-0.5">{{ $klienData['alamat'] }}</p> @endif
                </div>
                <div class="sm:text-right text-xs space-y-1">
                    <p><span class="text-slate-500">No. Penawaran:</span> <strong class="ml-1 tabular-nums">{{ $penawaran->nomor_penawaran }}</strong></p>
                    <p><span class="text-slate-500">Tanggal:</span> <strong class="ml-1">{{ $penawaran->tanggal_penawaran?->translatedFormat('d F Y') }}</strong></p>
                    <p><span class="text-slate-500">Berlaku Hingga:</span> <strong class="ml-1">{{ $penawaran->berlaku_hingga?->translatedFormat('d F Y') }}</strong></p>
                </div>
            </div>

            <div class="{{ $isPillHeader ? 'rounded-[14px] overflow-hidden' : ($isCleanLines ? 'border-y border-slate-200' : 'border border-slate-200 rounded-[10px]') }} overflow-hidden">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase tracking-wider" style="background-color: {{ $isCleanLines ? '#FFFFFF' : $tpl['utama'] }}; color: {{ $isCleanLines ? '#0F172A' : '#FFFFFF' }}; border-bottom: {{ $isCleanLines ? '2px solid ' . $tpl['aksen'] : 'none' }};">
                        <tr>
                            @if ($tataLetak === 'korporat-grid')
                                <th class="px-3 py-3 w-10 text-center border-r border-white/20">No</th>
                            @endif
                            <th class="px-4 py-3">Deskripsi</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3 text-right">Harga Satuan</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80">
                        @foreach ($penawaran->items as $idx => $item)
                            <tr class="{{ $tpl['gaya_tabel'] === 'zebra' && $idx % 2 === 1 ? 'bg-slate-50' : '' }}">
                                @if ($tataLetak === 'korporat-grid')
                                    <td class="px-3 py-3 text-center text-xs text-slate-500 border-r border-slate-200 tabular-nums">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                @endif
                                <td class="px-4 py-3 font-medium text-[#0F172A]">{{ $item->deskripsi }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ Str::rupiah($item->harga_satuan) }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Str::rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sm:w-80 sm:ml-auto space-y-2 text-sm">
                <div class="flex justify-between px-2">
                    <span class="text-slate-600">Subtotal</span>
                    <span class="tabular-nums font-medium">{{ Str::rupiah($penawaran->subtotal) }}</span>
                </div>
                @if ($penawaran->jumlah_diskon > 0)
                    <div class="flex justify-between px-2">
                        <span class="text-slate-600">Diskon</span>
                        <span class="tabular-nums font-medium text-rose-700">- {{ Str::rupiah($penawaran->jumlah_diskon) }}</span>
                    </div>
                @endif
                @if ($penawaran->jumlah_pajak > 0)
                    <div class="flex justify-between px-2">
                        <span class="text-slate-600">Pajak ({{ rtrim(rtrim(number_format((float) $penawaran->tarif_pajak, 2, ',', '.'), '0'), ',') }}%)</span>
                        <span class="tabular-nums font-medium">{{ Str::rupiah($penawaran->jumlah_pajak) }}</span>
                    </div>
                @endif
                @if (in_array($tataLetak, ['modern-split', 'kreatif-kartu'], true))
                    <div class="flex justify-between text-base font-bold px-4 py-2.5 rounded-full" style="background-color: {{ $tataLetak === 'kreatif-kartu' ? $tpl['aksen'] : $tpl['utama'] }}; color: {{ $tataLetak === 'kreatif-kartu' ? '#0F172A' : '#FFFFFF' }};">
                        <span>Total Penawaran</span>
                        <span class="tabular-nums">{{ Str::rupiah($penawaran->total) }}</span>
                    </div>
                @else
                    <div class="flex justify-between text-base font-bold pt-2 px-2 border-t" style="border-color: {{ $tpl['utama'] }}; color: {{ $tpl['utama'] }};">
                        <span>Total Penawaran</span>
                        <span class="tabular-nums">{{ Str::rupiah($penawaran->total) }}</span>
                    </div>
                @endif
            </div>

            @if ($penawaran->catatan)
                <div class="text-sm text-slate-600 whitespace-pre-line border-t border-slate-200/80 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Catatan</p>
                    {{ $penawaran->catatan }}
                </div>
            @endif

            @if ($penawaran->ttd_path || ! empty($stempelPath))
                <div class="pt-4 flex justify-end">
                    <div class="text-center min-w-[180px]">
                        <p class="text-xs text-[#0F172A]">Hormat kami, {{ $tanggalTtd }}</p>
                        <p class="text-xs font-semibold text-[#0F172A] mb-2">{{ $usahaData['nama_usaha'] ?? '' }}</p>
                        <div class="relative inline-flex items-center justify-center min-h-[64px]">
                            @if (! empty($stempelPath))
                                <img src="{{ asset('storage/' . $stempelPath) }}" alt="Stempel" class="h-16 object-contain opacity-85 {{ $penawaran->ttd_path ? '-mr-5' : '' }}">
                            @endif
                            @if ($penawaran->ttd_path)
                                <img src="{{ asset('storage/' . $penawaran->ttd_path) }}" alt="Tanda tangan" class="relative z-10 h-16 object-contain">
                            @endif
                        </div>
                        <p class="text-xs font-semibold text-[#0F172A] border-t border-slate-300 pt-1.5 mt-1.5">{{ $namaPemilik }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Panel Persetujuan / Respon Klien -->
    @if (session('respon_sukses'))
        <div class="mt-6 rounded-[12px] border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            {{ session('respon_sukses') }}
        </div>
    @endif

    @if ($errors->has('respon'))
        <div class="mt-6 rounded-[12px] border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            {{ $errors->first('respon') }}
        </div>
    @endif

    @if ($penawaran->status === \App\Enums\StatusPenawaran::Terkirim && ! $penawaran->isKedaluwarsa())
        <div class="mt-6 bg-white rounded-[12px] border border-slate-200/90 shadow-xs p-5 sm:p-6 space-y-4">
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">Konfirmasi Penawaran Harga</h2>
                <p class="text-xs text-slate-600 mt-0.5">Setujui penawaran ini atau kirimkan catatan revisi langsung kepada {{ $usahaData['nama_usaha'] ?? 'pemilik usaha' }}.</p>
            </div>

            <form method="POST" action="{{ route('publik.penawaran.respon', $penawaran->token_publik) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="catatan_klien" class="block text-xs font-medium text-slate-600 mb-1">Catatan (Opsional)</label>
                    <textarea
                        id="catatan_klien"
                        name="catatan_klien"
                        rows="2"
                        placeholder="Contoh: Setuju dengan harga ini, silakan terbitkan invoice. / Mohon revisi jumlah item..."
                        class="w-full rounded-[10px] border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                    ></textarea>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        name="keputusan"
                        value="setuju"
                        class="px-4 py-2.5 rounded-[10px] bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Setujui Penawaran
                    </button>
                    <button
                        type="submit"
                        name="keputusan"
                        value="tolak"
                        class="px-4 py-2.5 rounded-[10px] border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Tolak / Minta Revisi
                    </button>
                </div>
            </form>
        </div>
    @elseif ($penawaran->direspon_at)
        <div class="mt-6 rounded-[12px] border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700 space-y-1">
            <p class="font-semibold text-[#0F172A]">
                Direspon klien pada {{ $penawaran->direspon_at->translatedFormat('d F Y H:i') }} ({{ $penawaran->labelStatus() }})
            </p>
            @if ($penawaran->catatan_klien)
                <p class="text-slate-600">Catatan: "{{ $penawaran->catatan_klien }}"</p>
            @endif
        </div>
    @endif
@endcomponent
