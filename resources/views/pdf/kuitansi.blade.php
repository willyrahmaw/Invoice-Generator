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

    $klienData = $invoice->snapshot_klien ?? ($invoice->klien ? [
        'nama' => $invoice->klien->nama,
        'perusahaan' => $invoice->klien->perusahaan,
        'alamat' => $invoice->klien->alamat,
    ] : []);

    $logoFullPath = ! empty($usahaData['logo_path']) && file_exists(storage_path('app/public/' . $usahaData['logo_path']))
        ? storage_path('app/public/' . $usahaData['logo_path'])
        : null;

    $ttdFullPath = ! empty($invoice->ttd_path) && file_exists(storage_path('app/public/' . $invoice->ttd_path))
        ? storage_path('app/public/' . $invoice->ttd_path)
        : null;

    $stempelRelPath = $invoice->stempel_path ?? ($usahaData['stempel_path'] ?? $invoice->usaha->stempel_path);
    $stempelFullPath = ! empty($stempelRelPath) && file_exists(storage_path('app/public/' . $stempelRelPath))
        ? storage_path('app/public/' . $stempelRelPath)
        : null;

    $namaPemilik = $usahaData['nama_pemilik'] ?? ($invoice->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalBayar = ($invoice->tanggal_bayar ?? $invoice->updated_at ?? now())->translatedFormat('d F Y');
    $nomorKuitansi = str_replace('INV/', 'KWT/', (string) ($invoice->nomor_invoice ?? 'KWT-' . $invoice->id));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $nomorKuitansi }}</title>
    <style>
        @page { margin: 28px 34px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0F172A;
            font-size: 11px;
            line-height: 1.5;
            margin: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .box-kuitansi {
            border: 2px solid #1D4ED8;
            border-radius: 8px;
            padding: 20px 24px;
        }
        .header-table {
            border-bottom: 2px solid #E2E8F0;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .badge-lunas {
            display: inline-block;
            border: 2.5px solid #059669;
            color: #059669;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 3px;
            padding: 4px 14px;
            border-radius: 6px;
            text-transform: uppercase;
        }
        .judul {
            font-size: 18px;
            font-weight: bold;
            color: #1D4ED8;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }
        .row-detail td {
            padding: 7px 6px;
            vertical-align: top;
            border-bottom: 1px dashed #CBD5E1;
        }
        .label-kolom {
            width: 30%;
            color: #475569;
            font-weight: bold;
        }
        .nominal-box {
            background-color: #EFF6FF;
            border: 1.5px solid #1D4ED8;
            border-radius: 6px;
            padding: 10px 16px;
            font-size: 16px;
            font-weight: bold;
            color: #1D4ED8;
            display: inline-block;
        }
        .ttd-line {
            border-top: 1px solid #94A3B8;
            padding-top: 5px;
            margin-top: 6px;
            font-weight: bold;
            font-size: 10.5px;
        }
    </style>
</head>
<body>
    <div class="box-kuitansi">
        <table class="header-table">
            <tr>
                <td style="width: 65%; vertical-align: middle;">
                    @if ($logoFullPath)
                        <img src="{{ $logoFullPath }}" alt="Logo Usaha" style="max-height: 44px; margin-bottom: 6px;"><br>
                    @endif
                    <div style="font-size: 14px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat']))
                        <div style="font-size: 9.5px; color: #475569;">{{ $usahaData['alamat'] }}</div>
                    @endif
                    @if (! empty($usahaData['telepon']) || ! empty($usahaData['email']))
                        <div style="font-size: 9.5px; color: #64748B;">
                            {{ collect([$usahaData['telepon'] ?? null, $usahaData['email'] ?? null])->filter()->implode(' • ') }}
                        </div>
                    @endif
                </td>
                <td style="width: 35%; text-align: right; vertical-align: middle;">
                    <div class="judul">KUITANSI</div>
                    <div style="font-size: 10px; color: #475569; margin-bottom: 8px;">No: <strong>{{ $nomorKuitansi }}</strong></div>
                    <span class="badge-lunas">LUNAS</span>
                </td>
            </tr>
        </table>

        <table style="margin-bottom: 18px;">
            <tr class="row-detail">
                <td class="label-kolom">Sudah Terima Dari</td>
                <td>
                    <strong>{{ $klienData['nama'] ?? 'Klien' }}</strong>
                    @if (! empty($klienData['perusahaan']))
                        <div style="font-size: 10px; color: #475569;">{{ $klienData['perusahaan'] }}</div>
                    @endif
                </td>
            </tr>
            <tr class="row-detail">
                <td class="label-kolom">Untuk Pembayaran</td>
                <td>
                    Pelunasan Invoice Nomor <strong>{{ $invoice->nomor_invoice }}</strong>
                    ({{ $invoice->items->count() }} item)
                </td>
            </tr>
            <tr class="row-detail">
                <td class="label-kolom">Tanggal Pembayaran</td>
                <td><strong>{{ $tanggalBayar }}</strong></td>
            </tr>
            <tr class="row-detail">
                <td class="label-kolom" style="border-bottom: none; padding-top: 14px;">Jumlah Diterima</td>
                <td style="border-bottom: none; padding-top: 10px;">
                    <div class="nominal-box">{{ Str::rupiah($invoice->total) }}</div>
                </td>
            </tr>
        </table>

        <table style="margin-top: 24px;">
            <tr>
                <td style="width: 55%; vertical-align: bottom; font-size: 9.5px; color: #64748B;">
                    Kuitansi ini diterbitkan secara resmi sebagai bukti pembayaran yang sah atas invoice tersebut di atas.
                </td>
                <td style="width: 45%; text-align: right; vertical-align: bottom;">
                    <div style="display: inline-block; text-align: center; min-width: 170px;">
                        <div style="font-size: 10px; color: #0F172A;">{{ $tanggalBayar }}</div>
                        <div style="font-size: 10px; font-weight: bold; margin-bottom: 6px;">{{ $usahaData['nama_usaha'] ?? '' }}</div>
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
    </div>
</body>
</html>
