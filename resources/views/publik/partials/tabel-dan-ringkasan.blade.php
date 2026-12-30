@php
    use Illuminate\Support\Str;
    $isPillHeader = $tataLetak === 'kreatif-kartu';
    $isCleanLines = in_array($tataLetak, ['modern-split', 'minimalis'], true);
    $ringkasanSamping = in_array($tataLetak, ['modern-split', 'kreatif-kartu', 'eksekutif', 'korporat-grid'], true);
@endphp

<div class="{{ $isPillHeader ? 'rounded-[14px] overflow-hidden' : ($isCleanLines ? 'border-y border-slate-200' : 'border border-slate-200 rounded-[10px]') }} overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead
            class="text-xs uppercase tracking-wider"
            style="background-color: {{ $isCleanLines ? '#FFFFFF' : $tpl['utama'] }}; color: {{ $isCleanLines ? '#0F172A' : '#FFFFFF' }}; border-bottom: {{ $isCleanLines ? '2px solid ' . $tpl['aksen'] : 'none' }};"
        >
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
            @foreach ($invoice->items as $idx => $item)
                <tr class="{{ $tpl['gaya_tabel'] === 'zebra' && $idx % 2 === 1 ? 'bg-slate-50' : '' }}">
                    @if ($tataLetak === 'korporat-grid')
                        <td class="px-3 py-3 text-center text-xs text-slate-500 border-r border-slate-200 tabular-nums">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    @endif
                    <td class="px-4 py-3 font-medium text-[#0F172A] {{ $tpl['gaya_tabel'] === 'kotak' ? 'border-r border-slate-200' : '' }}">{{ $item->deskripsi }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-700 {{ $tpl['gaya_tabel'] === 'kotak' ? 'border-r border-slate-200' : '' }}">
                        {{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-700 {{ $tpl['gaya_tabel'] === 'kotak' ? 'border-r border-slate-200' : '' }}">{{ Str::rupiah($item->harga_satuan) }}</td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Str::rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="{{ $ringkasanSamping ? 'grid grid-cols-1 sm:grid-cols-12 gap-6 items-start' : 'space-y-6' }}">
    <div class="{{ $ringkasanSamping ? 'sm:col-span-6 space-y-4 order-1' : 'space-y-4 order-2' }}">
        @if ($tataLetak === 'kreatif-kartu')
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-1" style="color: {{ $tpl['utama'] }};">Tagihan Kepada</p>
                <p class="font-bold text-sm text-[#0F172A]">{{ $klienData['nama'] ?? 'Klien' }}</p>
                @if (! empty($klienData['perusahaan'])) <p class="text-xs text-slate-600">{{ $klienData['perusahaan'] }}</p> @endif
                @if (! empty($klienData['alamat'])) <p class="text-xs text-slate-500 mt-0.5">{{ $klienData['alamat'] }}</p> @endif
            </div>
        @endif

        @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']) || ! empty($qrisPath))
            <div class="p-4 rounded-[10px] bg-slate-50 border border-slate-200/80 text-sm space-y-3">
                @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']))
                    <div x-data="{ salinRek: false }">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Informasi Pembayaran</p>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-medium text-[#0F172A] tabular-nums text-xs sm:text-sm">
                                {{ $rekeningData['nama_bank'] ?? '' }}
                                {{ ! empty($rekeningData['no_rekening']) ? ' - ' . $rekeningData['no_rekening'] : '' }}
                                @if (! empty($rekeningData['atas_nama_rekening'])) (a.n. {{ $rekeningData['atas_nama_rekening'] }}) @endif
                            </p>
                            @if (! empty($rekeningData['no_rekening']))
                                <button type="button" x-on:click="window.salinTeks(@js($rekeningData['no_rekening'])); salinRek = true; setTimeout(() => salinRek = false, 2000)" class="px-2.5 py-1 rounded-[8px] border border-slate-300 bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-100 cursor-pointer">
                                    <span x-show="!salinRek">Salin Rekening</span>
                                    <span x-show="salinRek" x-cloak class="text-emerald-700">Tersalin!</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
                @if (! empty($qrisPath))
                    <div class="pt-2 border-t border-slate-200/80">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Pembayaran QRIS</p>
                        <img src="{{ asset('storage/' . $qrisPath) }}" alt="QRIS Pembayaran" class="max-h-36 rounded-[8px] border border-slate-200 bg-white p-1.5 object-contain">
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="space-y-2 text-sm {{ $ringkasanSamping ? 'sm:col-span-6 order-2' : 'sm:w-72 sm:ml-auto order-1' }}">
        <div class="flex justify-between px-2">
            <span class="text-slate-600">Subtotal</span>
            <span class="tabular-nums font-medium">{{ Str::rupiah($invoice->subtotal) }}</span>
        </div>
        @if ($invoice->jumlah_diskon > 0)
            <div class="flex justify-between px-2">
                <span class="text-slate-600">Diskon</span>
                <span class="tabular-nums font-medium text-rose-700">- {{ Str::rupiah($invoice->jumlah_diskon) }}</span>
            </div>
        @endif
        @if ($invoice->jumlah_pajak > 0)
            <div class="flex justify-between px-2">
                <span class="text-slate-600">Pajak ({{ rtrim(rtrim(number_format((float) $invoice->tarif_pajak, 2, ',', '.'), '0'), ',') }}%)</span>
                <span class="tabular-nums font-medium">{{ Str::rupiah($invoice->jumlah_pajak) }}</span>
            </div>
        @endif

        @if (in_array($tataLetak, ['modern-split', 'kreatif-kartu'], true))
            <div x-data="{ salinNom: false }" class="flex items-center justify-between text-base font-bold px-4 py-2.5 rounded-full text-white" style="background-color: {{ $tpl['utama'] }};">
                <span>Total</span>
                <div class="flex items-center gap-2">
                    <span class="tabular-nums">{{ Str::rupiah($invoice->total) }}</span>
                    <button type="button" x-on:click="window.salinTeks(@js((string) $invoice->sisaTagihan())); salinNom = true; setTimeout(() => salinNom = false, 2000)" class="px-2 py-0.5 rounded-full bg-white/90 text-[11px] font-semibold text-[#0F172A] cursor-pointer">
                        <span x-show="!salinNom">Salin</span>
                        <span x-show="salinNom" x-cloak class="text-emerald-700">Tersalin!</span>
                    </button>
                </div>
            </div>
        @else
            <div x-data="{ salinNom: false }" class="flex items-center justify-between text-base font-bold pt-2 px-2 border-t" style="border-color: {{ $tpl['utama'] }}; color: {{ $tpl['utama'] }};">
                <span>Total</span>
                <div class="flex items-center gap-2">
                    <span class="tabular-nums">{{ Str::rupiah($invoice->total) }}</span>
                    <button type="button" x-on:click="window.salinTeks(@js((string) $invoice->sisaTagihan())); salinNom = true; setTimeout(() => salinNom = false, 2000)" class="px-2 py-0.5 rounded-[6px] border border-slate-300 bg-white text-[11px] font-semibold text-[#0F172A] hover:bg-slate-100 cursor-pointer">
                        <span x-show="!salinNom">Salin</span>
                        <span x-show="salinNom" x-cloak class="text-emerald-700">Tersalin!</span>
                    </button>
                </div>
            </div>
        @endif

        @if ($invoice->total_dibayar > 0)
            <div class="flex justify-between px-2 text-emerald-700 text-xs pt-1">
                <span>Sudah Dibayar</span>
                <span class="tabular-nums font-semibold">- {{ Str::rupiah($invoice->total_dibayar) }}</span>
            </div>
            <div class="flex justify-between px-2 text-sm font-bold text-[#0F172A]">
                <span>Sisa Tagihan</span>
                <span class="tabular-nums">{{ Str::rupiah($invoice->sisaTagihan()) }}</span>
            </div>
        @endif
    </div>
</div>

@if ($invoice->pembayarans->isNotEmpty())
    <div class="rounded-[10px] border border-emerald-200/80 bg-emerald-50/50 p-4 text-xs space-y-2">
        <p class="font-semibold uppercase tracking-wider text-emerald-800">Riwayat Pembayaran</p>
        <div class="divide-y divide-emerald-200/60">
            @foreach ($invoice->pembayarans as $bayar)
                <div class="py-1.5 flex items-center justify-between gap-2">
                    <div>
                        <span class="font-medium text-[#0F172A]">{{ $bayar->tanggal_bayar?->translatedFormat('d F Y') ?? '-' }}</span>
                        @if ($bayar->catatan)
                            <span class="text-slate-600"> &bull; {{ $bayar->catatan }}</span>
                        @endif
                    </div>
                    <span class="font-semibold text-emerald-800 tabular-nums">{{ Str::rupiah($bayar->jumlah) }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($invoice->catatan)
    <div class="text-sm text-slate-600 whitespace-pre-line border-t border-slate-200/80 pt-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Catatan</p>
        {{ $invoice->catatan }}
    </div>
@endif

@if ($invoice->ttd_path || ! empty($stempelPath))
    <div class="pt-4 flex {{ $tataLetak === 'korporat-grid' ? 'justify-between items-end' : 'justify-end' }}">
        @if ($tataLetak === 'korporat-grid')
            <div class="text-center min-w-[160px]">
                <p class="text-xs text-slate-600 mb-14">Penerima / Klien</p>
                <p class="text-xs font-semibold text-[#0F172A] border-t border-slate-300 pt-1.5">{{ $klienData['nama'] ?? 'Klien' }}</p>
            </div>
        @endif
        <div class="text-center min-w-[180px]">
            <p class="text-xs text-[#0F172A]">Hormat kami, {{ $tanggalTtd }}</p>
            <p class="text-xs font-semibold text-[#0F172A] mb-2">{{ $usahaData['nama_usaha'] ?? '' }}</p>
            <div class="relative inline-flex items-center justify-center min-h-[64px]">
                @if (! empty($stempelPath))
                    <img src="{{ asset('storage/' . $stempelPath) }}" alt="Stempel Usaha" class="h-16 object-contain opacity-85 pointer-events-none select-none {{ $invoice->ttd_path ? '-mr-5' : '' }}">
                @endif
                @if ($invoice->ttd_path)
                    <img src="{{ asset('storage/' . $invoice->ttd_path) }}" alt="Tanda tangan" class="relative z-10 h-16 object-contain">
                @endif
            </div>
            <p class="text-xs font-semibold text-[#0F172A] border-t border-slate-300 pt-1.5 mt-1.5">{{ $namaPemilik }}</p>
        </div>
    </div>
@endif
