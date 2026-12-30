@php
    use Illuminate\Support\Str;
    $ringkasanSamping = in_array($tataLetak, ['modern-split', 'kreatif-kartu', 'eksekutif', 'korporat-grid'], true);
@endphp

<table class="items-table">
    <thead>
        <tr>
            @if ($tataLetak === 'korporat-grid')
                <th style="width: 7%; text-align: center; border-right: 1px solid rgba(255,255,255,0.2);">No</th>
            @endif
            <th style="width: {{ $tataLetak === 'korporat-grid' ? '41%' : '46%' }};">Deskripsi</th>
            <th class="text-right" style="width: 14%;">Jumlah</th>
            <th class="text-right" style="width: 19%;">Harga Satuan</th>
            <th class="text-right" style="width: 19%;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @php $pakaiKotak = $tpl['gaya_tabel'] === 'kotak' || $tataLetak === 'korporat-grid'; @endphp
        @foreach ($invoice->items as $idx => $item)
            <tr class="{{ $tpl['gaya_tabel'] === 'zebra' && $idx % 2 === 1 ? 'row-zebra' : '' }}">
                @if ($tataLetak === 'korporat-grid')
                    <td style="text-align: center; color: #64748B;" class="cell-kotak">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                @endif
                <td class="{{ $pakaiKotak ? 'cell-kotak' : '' }}">{{ $item->deskripsi }}</td>
                <td class="text-right {{ $pakaiKotak ? 'cell-kotak' : '' }}">
                    {{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}
                </td>
                <td class="text-right {{ $pakaiKotak ? 'cell-kotak' : '' }}">{{ Str::rupiah($item->harga_satuan) }}</td>
                <td class="text-right"><strong>{{ Str::rupiah($item->subtotal) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
    @if ($tataLetak === 'korporat-grid')
        <tfoot>
            <tr style="background-color: #F8FAFC; font-weight: bold;">
                <td colspan="4" class="text-right cell-kotak" style="padding: 7px 9px;">Jumlah Total Item</td>
                <td class="text-right" style="padding: 7px 9px;">{{ Str::rupiah($invoice->subtotal) }}</td>
            </tr>
        </tfoot>
    @endif
</table>

@if ($ringkasanSamping)
    <table style="margin-top: 18px;">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 14px;">
                @if ($tataLetak === 'kreatif-kartu')
                    <div style="margin-bottom: 12px;">
                        <div class="section-label" style="color: {{ $tpl['utama'] }};">Tagihan Kepada</div>
                        <strong>{{ $klienData['nama'] ?? 'Klien' }}</strong>
                        @if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif
                        @if (! empty($klienData['alamat'])) <div class="muted">{{ $klienData['alamat'] }}</div> @endif
                    </div>
                @endif
                @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']) || $qrisFullPath)
                    <div class="box-rekening">
                        @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']))
                            <div class="section-label">Informasi Pembayaran</div>
                            <div>
                                <strong>{{ $rekeningData['nama_bank'] ?? '' }}</strong>
                                {{ ! empty($rekeningData['no_rekening']) ? ' - ' . $rekeningData['no_rekening'] : '' }}
                                @if (! empty($rekeningData['atas_nama_rekening'])) (a.n. {{ $rekeningData['atas_nama_rekening'] }}) @endif
                            </div>
                        @endif
                        @if ($qrisFullPath)
                            <div style="margin-top: 8px;">
                                <div class="section-label">QRIS</div>
                                <img src="{{ $qrisFullPath }}" alt="QRIS" style="max-height: 95px;">
                            </div>
                        @endif
                    </div>
                @endif
            </td>
            <td style="width: 48%; vertical-align: top;">
                <table class="summary-table-full">
                    <tr><td class="muted">Subtotal</td><td class="text-right">{{ Str::rupiah($invoice->subtotal) }}</td></tr>
                    @if ($invoice->jumlah_diskon > 0)
                        <tr><td class="muted">Diskon</td><td class="text-right" style="color: #BE123C;">- {{ Str::rupiah($invoice->jumlah_diskon) }}</td></tr>
                    @endif
                    @if ($invoice->jumlah_pajak > 0)
                        <tr><td class="muted">Pajak ({{ rtrim(rtrim(number_format((float) $invoice->tarif_pajak, 2, ',', '.'), '0'), ',') }}%)</td><td class="text-right">{{ Str::rupiah($invoice->jumlah_pajak) }}</td></tr>
                    @endif
                    @if (in_array($tataLetak, ['modern-split', 'kreatif-kartu'], true))
                        <tr style="background-color: {{ $tpl['utama'] }}; color: #FFFFFF; font-weight: bold; font-size: 12.5px;">
                            <td style="padding: 8px 11px; border-top-left-radius: 8px; border-bottom-left-radius: 8px;">Total</td>
                            <td class="text-right" style="padding: 8px 11px; border-top-right-radius: 8px; border-bottom-right-radius: 8px;">{{ Str::rupiah($invoice->total) }}</td>
                        </tr>
                    @else
                        <tr class="summary-total"><td>Total</td><td class="text-right">{{ Str::rupiah($invoice->total) }}</td></tr>
                    @endif
                    @if ($invoice->total_dibayar > 0)
                        <tr><td style="color: #065F46;">Sudah Dibayar</td><td class="text-right" style="color: #065F46;">- {{ Str::rupiah($invoice->total_dibayar) }}</td></tr>
                        <tr><td><strong>Sisa Tagihan</strong></td><td class="text-right"><strong>{{ Str::rupiah($invoice->sisaTagihan()) }}</strong></td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
@else
    <table class="summary-table">
        <tr><td class="muted">Subtotal</td><td class="text-right">{{ Str::rupiah($invoice->subtotal) }}</td></tr>
        @if ($invoice->jumlah_diskon > 0)
            <tr><td class="muted">Diskon</td><td class="text-right" style="color: #BE123C;">- {{ Str::rupiah($invoice->jumlah_diskon) }}</td></tr>
        @endif
        @if ($invoice->jumlah_pajak > 0)
            <tr><td class="muted">Pajak ({{ rtrim(rtrim(number_format((float) $invoice->tarif_pajak, 2, ',', '.'), '0'), ',') }}%)</td><td class="text-right">{{ Str::rupiah($invoice->jumlah_pajak) }}</td></tr>
        @endif
        <tr class="summary-total"><td>Total</td><td class="text-right">{{ Str::rupiah($invoice->total) }}</td></tr>
        @if ($invoice->total_dibayar > 0)
            <tr><td style="color: #065F46;">Sudah Dibayar</td><td class="text-right" style="color: #065F46;">- {{ Str::rupiah($invoice->total_dibayar) }}</td></tr>
            <tr><td><strong>Sisa Tagihan</strong></td><td class="text-right"><strong>{{ Str::rupiah($invoice->sisaTagihan()) }}</strong></td></tr>
        @endif
    </table>

    @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']) || $qrisFullPath)
        <div class="box-rekening" style="margin-top: 16px;">
            @if (! empty($rekeningData['nama_bank']) || ! empty($rekeningData['no_rekening']))
                <div class="section-label">Informasi Pembayaran</div>
                <div>
                    <strong>{{ $rekeningData['nama_bank'] ?? '' }}</strong>
                    {{ ! empty($rekeningData['no_rekening']) ? ' - ' . $rekeningData['no_rekening'] : '' }}
                    @if (! empty($rekeningData['atas_nama_rekening'])) (a.n. {{ $rekeningData['atas_nama_rekening'] }}) @endif
                </div>
            @endif
            @if ($qrisFullPath)
                <div style="margin-top: 8px;">
                    <div class="section-label">QRIS</div>
                    <img src="{{ $qrisFullPath }}" alt="QRIS" style="max-height: 95px;">
                </div>
            @endif
        </div>
    @endif
@endif

@if ($invoice->pembayarans->isNotEmpty())
    <div style="margin-top: 14px; padding: 9px 11px; background-color: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 6px; font-size: 10px;">
        <div class="section-label" style="color: #166534;">Riwayat Pembayaran</div>
        <table>
            @foreach ($invoice->pembayarans as $bayar)
                <tr>
                    <td style="padding: 2px 0; color: #0F172A;">
                        {{ $bayar->tanggal_bayar?->translatedFormat('d F Y') ?? '-' }}
                        @if ($bayar->catatan)
                            <span class="muted"> &bull; {{ $bayar->catatan }}</span>
                        @endif
                    </td>
                    <td class="text-right" style="padding: 2px 0; font-weight: bold; color: #166534;">{{ Str::rupiah($bayar->jumlah) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if ($invoice->catatan)
    <div style="margin-top: 14px; padding-top: 10px; border-top: 1px solid #E2E8F0; font-size: 10px; color: #334155;">
        <div class="section-label">Catatan</div>
        <div>{!! nl2br(e($invoice->catatan)) !!}</div>
    </div>
@endif

@if ($ttdFullPath || $stempelFullPath)
    <table style="margin-top: 24px;">
        <tr>
            @if ($tataLetak === 'korporat-grid')
                <td style="width: 50%; vertical-align: bottom; text-align: center;">
                    <div style="display: inline-block; min-width: 150px;">
                        <div class="muted" style="margin-bottom: 48px;">Penerima / Klien</div>
                        <div class="ttd-line">{{ $klienData['nama'] ?? 'Klien' }}</div>
                    </div>
                </td>
            @else
                <td style="width: 50%;"></td>
            @endif
            <td style="width: 50%; vertical-align: bottom; text-align: right;">
                <div class="ttd-box">
                    <div style="font-size: 10.5px; color: #0F172A;">Hormat kami, {{ $tanggalTtd }}</div>
                    <div style="font-size: 10.5px; font-weight: bold; color: #0F172A; margin-bottom: 6px;">{{ $usahaData['nama_usaha'] ?? '' }}</div>
                    <div style="min-height: 60px;">
                        @if ($stempelFullPath)
                            <img src="{{ $stempelFullPath }}" alt="Stempel" style="max-height: 58px; opacity: 0.85; margin-right: {{ $ttdFullPath ? '-18px' : '0' }};">
                        @endif
                        @if ($ttdFullPath)
                            <img src="{{ $ttdFullPath }}" alt="Tanda tangan" style="max-height: 60px;">
                        @endif
                    </div>
                    <div class="ttd-line">{{ $namaPemilik }}</div>
                </div>
            </td>
        </tr>
    </table>
@endif
