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
        'alamat' => $penawaran->klien->alamat,
    ] : []);

    $logoFullPath = ! empty($usahaData['logo_path']) && file_exists(storage_path('app/public/' . $usahaData['logo_path']))
        ? storage_path('app/public/' . $usahaData['logo_path'])
        : null;
    $ttdFullPath = ! empty($penawaran->ttd_path) && file_exists(storage_path('app/public/' . $penawaran->ttd_path))
        ? storage_path('app/public/' . $penawaran->ttd_path)
        : null;
    $stempelRelPath = $penawaran->stempel_path ?? ($usahaData['stempel_path'] ?? $penawaran->usaha->stempel_path);
    $stempelFullPath = ! empty($stempelRelPath) && file_exists(storage_path('app/public/' . $stempelRelPath))
        ? storage_path('app/public/' . $stempelRelPath)
        : null;

    $tpl = $penawaran->konfigurasiTemplate();
    $tataLetak = $tpl['tata_letak'];
    $isCleanLines = in_array($tataLetak, ['modern-split', 'minimalis'], true);
    $namaPemilik = $usahaData['nama_pemilik'] ?? ($penawaran->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalTtd = $penawaran->tanggal_penawaran?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Penawaran {{ $penawaran->nomor_penawaran ?? 'Draf' }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 11px; line-height: 1.5; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .text-right { text-align: right; }
        .muted { color: #64748B; font-size: 10px; }
        .items th {
            background-color: {{ $isCleanLines ? '#FFFFFF' : $tpl['utama'] }};
            color: {{ $isCleanLines ? '#0F172A' : '#FFFFFF' }};
            border-bottom: {{ $isCleanLines ? '2px solid ' . $tpl['aksen'] : 'none' }};
            font-size: 9.5px;
            text-transform: uppercase;
            padding: 8px 10px;
            text-align: left;
        }
        .items td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; }
        .ttd-line { border-top: 1px solid #94A3B8; padding-top: 5px; margin-top: 6px; font-weight: bold; font-size: 10.5px; }
    </style>
</head>
<body>
    @if ($tataLetak === 'modern-split')
        <table style="margin-bottom: 18px;">
            <tr>
                <td style="width: 60%; background-color: {{ $tpl['utama'] }}; color: #FFFFFF; padding: 14px 16px;">
                    @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 36px; background: #fff; padding: 2px; border-radius: 4px; margin-bottom: 6px;"><br> @endif
                    <div style="font-size: 14px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat'])) <div style="font-size: 9.5px; opacity: 0.9;">{{ $usahaData['alamat'] }}</div> @endif
                </td>
                <td style="width: 40%; text-align: right; padding: 14px 16px; border-bottom: 1px solid #E2E8F0;">
                    <div style="font-size: 20px; font-weight: bold; color: {{ $tpl['utama'] }};">Penawaran</div>
                </td>
            </tr>
        </table>
    @elseif ($tataLetak === 'eksekutif')
        <div style="text-align: center; background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-bottom: 2px solid {{ $tpl['aksen'] }}; padding: 16px; margin-bottom: 16px;">
            @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 40px; margin-bottom: 6px;"><br> @endif
            <div style="font-size: 10px; font-weight: bold; letter-spacing: 3px; color: {{ $tpl['aksen'] }};">PENAWARAN HARGA</div>
            <div style="font-size: 15px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
        </div>
    @else
        <table style="border-top: 4px solid {{ $tpl['utama'] }}; border-bottom: 2px solid {{ $tpl['utama'] }}; padding: 10px 0; margin-bottom: 18px;">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 44px; margin-bottom: 6px;"><br> @endif
                    <div style="font-size: 15px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat'])) <div class="muted">{{ $usahaData['alamat'] }}</div> @endif
                </td>
                <td style="width: 40%; text-align: right; vertical-align: top;">
                    <div style="font-size: 11px; font-weight: bold; color: {{ $tpl['utama'] }}; letter-spacing: 1.5px;">PENAWARAN HARGA</div>
                    <div style="font-size: 14px; font-weight: bold; margin: 3px 0;">{{ $penawaran->nomor_penawaran ?? 'DRAF' }}</div>
                </td>
            </tr>
        </table>
    @endif

    <table style="margin-bottom: 16px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="muted" style="text-transform: uppercase; font-weight: bold;">Kepada</div>
                <div style="font-weight: bold; font-size: 12px;">{{ $klienData['nama'] ?? 'Klien' }}</div>
                @if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif
                @if (! empty($klienData['alamat'])) <div class="muted">{{ $klienData['alamat'] }}</div> @endif
            </td>
            <td style="width: 45%; text-align: right; vertical-align: top;">
                <div class="muted">No: <strong>{{ $penawaran->nomor_penawaran ?? 'DRAF' }}</strong></div>
                <div class="muted">Tanggal: <strong>{{ $penawaran->tanggal_penawaran?->translatedFormat('d F Y') }}</strong></div>
                <div class="muted">Berlaku Hingga: <strong>{{ $penawaran->berlaku_hingga?->translatedFormat('d F Y') }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="items" style="margin-bottom: 16px;">
        <thead>
            <tr>
                @if ($tataLetak === 'korporat-grid')
                    <th style="width: 30px; text-align: center;">No</th>
                @endif
                <th>Deskripsi</th>
                <th class="text-right">Jumlah</th>
                <th class="text-right">Harga Satuan</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penawaran->items as $idx => $item)
                <tr style="{{ $tpl['gaya_tabel'] === 'zebra' && $idx % 2 === 1 ? 'background-color: #F8FAFC;' : '' }}">
                    @if ($tataLetak === 'korporat-grid')
                        <td style="text-align: center;">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    @endif
                    <td>{{ $item->deskripsi }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}</td>
                    <td class="text-right">{{ Str::rupiah($item->harga_satuan) }}</td>
                    <td class="text-right"><strong>{{ Str::rupiah($item->subtotal) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width: 45%; margin-left: auto;">
        <tr><td class="muted" style="padding: 3px 0;">Subtotal</td><td class="text-right">{{ Str::rupiah($penawaran->subtotal) }}</td></tr>
        @if ($penawaran->jumlah_diskon > 0)
            <tr><td class="muted" style="padding: 3px 0;">Diskon</td><td class="text-right" style="color: #BE123C;">- {{ Str::rupiah($penawaran->jumlah_diskon) }}</td></tr>
        @endif
        @if ($penawaran->jumlah_pajak > 0)
            <tr><td class="muted" style="padding: 3px 0;">Pajak ({{ rtrim(rtrim(number_format((float) $penawaran->tarif_pajak, 2, ',', '.'), '0'), ',') }}%)</td><td class="text-right">{{ Str::rupiah($penawaran->jumlah_pajak) }}</td></tr>
        @endif
        <tr>
            <td style="padding-top: 8px; border-top: 1.5px solid {{ $tpl['utama'] }}; font-weight: bold; color: {{ $tpl['utama'] }};">Total Penawaran</td>
            <td class="text-right" style="padding-top: 8px; border-top: 1.5px solid {{ $tpl['utama'] }}; font-weight: bold; color: {{ $tpl['utama'] }};">{{ Str::rupiah($penawaran->total) }}</td>
        </tr>
    </table>

    @if ($penawaran->catatan)
        <div style="margin-top: 14px; padding-top: 10px; border-top: 1px solid #E2E8F0; font-size: 10px; color: #334155;">
            <div class="muted" style="text-transform: uppercase; font-weight: bold;">Catatan</div>
            <div>{!! nl2br(e($penawaran->catatan)) !!}</div>
        </div>
    @endif

    @if ($ttdFullPath || $stempelFullPath)
        <table style="margin-top: 24px;">
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%; text-align: right;">
                    <div style="display: inline-block; text-align: center; min-width: 170px;">
                        <div style="font-size: 10.5px;">Hormat kami, {{ $tanggalTtd }}</div>
                        <div style="font-size: 10.5px; font-weight: bold; margin-bottom: 6px;">{{ $usahaData['nama_usaha'] ?? '' }}</div>
                        <div style="min-height: 58px;">
                            @if ($stempelFullPath)
                                <img src="{{ $stempelFullPath }}" alt="Stempel" style="max-height: 56px; opacity: 0.85; margin-right: {{ $ttdFullPath ? '-18px' : '0' }};">
                            @endif
                            @if ($ttdFullPath)
                                <img src="{{ $ttdFullPath }}" alt="Tanda tangan" style="max-height: 58px;">
                            @endif
                        </div>
                        <div class="ttd-line">{{ $namaPemilik }}</div>
                    </div>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
