@php
    $dokumen = $suratJalan ?? $invoice;
    $isModelSuratJalan = isset($suratJalan);

    $usahaData = $dokumen->snapshot_usaha ?? [
        'nama_usaha' => $dokumen->usaha->nama_usaha,
        'nama_pemilik' => $dokumen->usaha->user?->name,
        'alamat' => $dokumen->usaha->alamat,
        'telepon' => $dokumen->usaha->telepon,
        'email' => $dokumen->usaha->email,
        'logo_path' => $dokumen->usaha->logo_path,
        'stempel_path' => $dokumen->usaha->stempel_path,
    ];

    $klienData = $dokumen->snapshot_klien ?? ($dokumen->klien ? [
        'nama' => $dokumen->klien->nama,
        'perusahaan' => $dokumen->klien->perusahaan,
        'telepon' => $dokumen->klien->telepon,
        'alamat' => $dokumen->klien->alamat,
    ] : []);

    $logoFullPath = ! empty($usahaData['logo_path']) && file_exists(storage_path('app/public/' . $usahaData['logo_path']))
        ? storage_path('app/public/' . $usahaData['logo_path'])
        : null;

    $ttdFullPath = ! empty($dokumen->ttd_path) && file_exists(storage_path('app/public/' . $dokumen->ttd_path))
        ? storage_path('app/public/' . $dokumen->ttd_path)
        : null;

    $stempelRelPath = $dokumen->stempel_path ?? ($usahaData['stempel_path'] ?? $dokumen->usaha->stempel_path);
    $stempelFullPath = ! empty($stempelRelPath) && file_exists(storage_path('app/public/' . $stempelRelPath))
        ? storage_path('app/public/' . $stempelRelPath)
        : null;

    $namaPemilik = $usahaData['nama_pemilik'] ?? ($dokumen->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalKirim = ($isModelSuratJalan ? $dokumen->tanggal_kirim : ($dokumen->tanggal_terbit ?? now()))->translatedFormat('d F Y');
    $nomorSuratJalan = $isModelSuratJalan
        ? $dokumen->nomor_surat_jalan
        : str_replace('INV/', 'SJ/', (string) ($dokumen->nomor_invoice ?? 'SJ-' . $dokumen->id));
    $refInvoice = $isModelSuratJalan ? $dokumen->invoice?->nomor_invoice : $dokumen->nomor_invoice;

    $pakaiKurir = $isModelSuratJalan ? (bool) $dokumen->pakai_kurir : false;
    $namaEkspedisi = $isModelSuratJalan ? $dokumen->nama_ekspedisi : null;
    $namaKurir = $isModelSuratJalan ? $dokumen->nama_kurir : null;
    $noResiPlat = $isModelSuratJalan ? $dokumen->no_resi_plat : null;

    $items = $dokumen->items;
    $totalQty = (float) $items->sum('jumlah');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Jalan {{ $nomorSuratJalan }}</title>
    <style>
        @page { margin: 26px 32px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0F172A;
            font-size: 10.5px;
            line-height: 1.45;
            margin: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #64748B; font-size: 9.5px; }
        .accent-top {
            height: 5px;
            background-color: #1D4ED8;
            margin-bottom: 14px;
        }
        .kop-table {
            border-bottom: 2px solid #0F172A;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .meta-box {
            border: 1.5px solid #0F172A;
            width: 100%;
        }
        .meta-box td {
            padding: 4px 8px;
            border-bottom: 1px solid #CBD5E1;
            font-size: 9.5px;
        }
        .meta-box tr:last-child td {
            border-bottom: none;
        }
        .meta-label {
            background-color: #F1F5F9;
            color: #334155;
            font-weight: bold;
            width: 42%;
            border-right: 1px solid #CBD5E1;
        }
        .info-card {
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            padding: 9px 12px;
            vertical-align: top;
        }
        .info-title {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1D4ED8;
            border-bottom: 1px solid #CBD5E1;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .items th {
            background-color: #0F172A;
            color: #FFFFFF;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 8px;
            border: 1px solid #0F172A;
            text-align: left;
        }
        .items td {
            padding: 7px 8px;
            border: 1px solid #CBD5E1;
            vertical-align: middle;
        }
        .items tr.zebra td {
            background-color: #F8FAFC;
        }
        .items tfoot td {
            background-color: #EFF6FF;
            font-weight: bold;
            border: 1px solid #93C5FD;
            padding: 7px 8px;
        }
        .check-box {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1.5px solid #475569;
            border-radius: 2px;
        }
        .disclaimer-box {
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            padding: 8px 11px;
            font-size: 9px;
            color: #475569;
            margin-bottom: 18px;
        }
        .ttd-line {
            border-top: 1px solid #64748B;
            padding-top: 4px;
            margin-top: 4px;
            font-weight: bold;
            font-size: 10px;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #E2E8F0;
            font-size: 8.5px;
            color: #94A3B8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="accent-top"></div>

    <!-- Kop Surat & Kotak Identitas Dokumen -->
    <table class="kop-table">
        <tr>
            <td style="width: 56%; vertical-align: top; padding-right: 14px;">
                @if ($logoFullPath)
                    <img src="{{ $logoFullPath }}" alt="Logo Usaha" style="max-height: 46px; margin-bottom: 6px;"><br>
                @endif
                <div style="font-size: 15px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px;">
                    {{ $usahaData['nama_usaha'] ?? '-' }}
                </div>
                @if (! empty($usahaData['alamat']))
                    <div class="muted" style="margin-top: 2px;">{{ $usahaData['alamat'] }}</div>
                @endif
                @if (! empty($usahaData['telepon']) || ! empty($usahaData['email']))
                    <div class="muted" style="margin-top: 2px;">
                        {{ collect([$usahaData['telepon'] ? 'Telp: ' . $usahaData['telepon'] : null, $usahaData['email'] ? 'Email: ' . $usahaData['email'] : null])->filter()->implode('  |  ') }}
                    </div>
                @endif
            </td>
            <td style="width: 44%; vertical-align: top;">
                <div style="text-align: right; margin-bottom: 6px;">
                    <span style="font-size: 16px; font-weight: bold; color: #1D4ED8; letter-spacing: 1px;">SURAT JALAN</span>
                    <div style="font-size: 8.5px; color: #64748B; text-transform: uppercase; letter-spacing: 1.5px;">Delivery Order</div>
                </div>
                <table class="meta-box">
                    <tr>
                        <td class="meta-label">No. Surat Jalan</td>
                        <td><strong>{{ $nomorSuratJalan }}</strong></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Ref. Invoice</td>
                        <td><strong>{{ $refInvoice ?? '-' }}</strong></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Tanggal Kirim</td>
                        <td>{{ $tanggalKirim }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Informasi Penerima & Pengiriman -->
    @if ($pakaiKurir)
        <table style="margin-bottom: 14px;">
            <tr>
                <td class="info-card" style="width: 52%;">
                    <div class="info-title">Kepada / Penerima Barang</div>
                    <div style="font-weight: bold; font-size: 11.5px;">{{ $klienData['nama'] ?? 'Klien' }}</div>
                    @if (! empty($klienData['perusahaan']))
                        <div style="font-size: 10px; font-weight: bold; color: #334155;">{{ $klienData['perusahaan'] }}</div>
                    @endif
                    @if (! empty($klienData['alamat']))
                        <div class="muted" style="margin-top: 3px;">{{ $klienData['alamat'] }}</div>
                    @endif
                    @if (! empty($klienData['telepon']))
                        <div class="muted" style="margin-top: 2px;">Telp: {{ $klienData['telepon'] }}</div>
                    @endif
                </td>
                <td style="width: 3%;"></td>
                <td class="info-card" style="width: 45%;">
                    <div class="info-title">Detail Pengiriman (Kurir / Ekspedisi)</div>
                    <table>
                        <tr>
                            <td class="muted" style="width: 42%; padding: 2px 0;">Ekspedisi / Kurir</td>
                            <td style="padding: 2px 0;">: <strong>{{ $namaEkspedisi ?: '_________________' }}</strong></td>
                        </tr>
                        <tr>
                            <td class="muted" style="padding: 2px 0;">No. Polisi / Resi</td>
                            <td style="padding: 2px 0;">: <strong>{{ $noResiPlat ?: '_________________' }}</strong></td>
                        </tr>
                        <tr>
                            <td class="muted" style="padding: 2px 0;">Kondisi Barang</td>
                            <td style="padding: 2px 0;">: Baik &amp; Lengkap</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    @else
        <div class="info-card" style="margin-bottom: 14px;">
            <div class="info-title">Kepada / Penerima Barang</div>
            <div style="font-weight: bold; font-size: 11.5px;">{{ $klienData['nama'] ?? 'Klien' }}</div>
            @if (! empty($klienData['perusahaan']))
                <div style="font-size: 10px; font-weight: bold; color: #334155;">{{ $klienData['perusahaan'] }}</div>
            @endif
            @if (! empty($klienData['alamat']))
                <div class="muted" style="margin-top: 3px;">{{ $klienData['alamat'] }}</div>
            @endif
            @if (! empty($klienData['telepon']))
                <div class="muted" style="margin-top: 2px;">Telp: {{ $klienData['telepon'] }}</div>
            @endif
        </div>
    @endif

    <div style="font-size: 10px; color: #334155; margin-bottom: 8px;">
        Bersama ini kami kirimkan barang / hasil pekerjaan sesuai rincian di bawah ini untuk dapat diperiksa dan diterima dengan baik:
    </div>

    <!-- Tabel Daftar Barang / Jasa -->
    <table class="items" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="width: 32px; text-align: center;">No</th>
                <th>Deskripsi Barang / Jasa</th>
                <th style="width: 72px; text-align: right;">Qty</th>
                <th style="width: 72px;">Satuan</th>
                <th style="width: 36px; text-align: center;">Cek</th>
                <th style="width: 115px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $idx => $item)
                <tr class="{{ $idx % 2 === 1 ? 'zebra' : '' }}">
                    <td style="text-align: center; color: #475569;">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td><strong>{{ $item->deskripsi }}</strong></td>
                    <td style="text-align: right; font-weight: bold;">{{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }}</td>
                    <td>{{ $item->satuan ?: '-' }}</td>
                    <td style="text-align: center;"><span class="check-box"></span></td>
                    <td>{{ $item->keterangan ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: right;">Total Item ({{ $items->count() }} jenis)</td>
                <td style="text-align: right;">{{ rtrim(rtrim(number_format($totalQty, 2, ',', '.'), '0'), ',') }}</td>
                <td colspan="3">Unit / Paket</td>
            </tr>
        </tfoot>
    </table>

    @if ($dokumen->catatan)
        <div style="margin-bottom: 12px; padding: 8px 11px; border: 1px dashed #94A3B8; font-size: 9.5px; color: #334155;">
            <div class="muted" style="text-transform: uppercase; font-weight: bold; margin-bottom: 2px;">Catatan Pengiriman</div>
            <div>{!! nl2br(e($dokumen->catatan)) !!}</div>
        </div>
    @endif

    <!-- Pernyataan Resmi Penerimaan -->
    <div class="disclaimer-box">
        <strong>Perhatian:</strong> Barang-barang tersebut di atas telah diperiksa dan diterima dalam keadaan baik, cukup, dan sesuai dengan pesanan. Klaim atas kekurangan atau kerusakan barang setelah surat jalan ini ditandatangani tidak dapat dilayani.
    </div>

    <!-- Tanda Tangan: 3 Kolom jika pakaiKurir, 2 Kolom jika tanpa kurir -->
    <table style="margin-top: 10px;">
        <tr>
            <td style="width: {{ $pakaiKurir ? '32%' : '48%' }}; text-align: center; vertical-align: bottom; padding: 0 8px;">
                <div style="font-size: 9.5px; color: #334155; margin-bottom: 56px;">
                    Diterima Oleh,<br>
                    <strong>Penerima</strong>
                </div>
                <div class="ttd-line">{{ $klienData['nama'] ?? 'Nama & Stempel' }}</div>
                <div class="muted" style="margin-top: 2px;">Tgl: .... / .... / ........</div>
            </td>
            @if ($pakaiKurir)
                <td style="width: 32%; text-align: center; vertical-align: bottom; padding: 0 8px;">
                    <div style="font-size: 9.5px; color: #334155; margin-bottom: 56px;">
                        Dikirim Oleh,<br>
                        <strong>Pengemudi / Kurir</strong>
                    </div>
                    <div class="ttd-line">{{ $namaKurir ?: '( ___________________ )' }}</div>
                    <div class="muted" style="margin-top: 2px;">Nama Jelas &amp; TTD</div>
                </td>
            @endif
            <td style="width: {{ $pakaiKurir ? '36%' : '52%' }}; text-align: center; vertical-align: bottom; padding: 0 8px;">
                <div style="font-size: 9.5px; color: #0F172A;">Hormat kami, {{ $tanggalKirim }}</div>
                <div style="font-size: 9.5px; font-weight: bold; margin-bottom: 6px;">{{ $usahaData['nama_usaha'] ?? '' }}</div>
                <div style="min-height: 54px;">
                    @if ($stempelFullPath)
                        <img src="{{ $stempelFullPath }}" alt="Stempel" style="max-height: 52px; opacity: 0.85; margin-right: {{ $ttdFullPath ? '-18px' : '0' }};">
                    @endif
                    @if ($ttdFullPath)
                        <img src="{{ $ttdFullPath }}" alt="Tanda tangan" style="max-height: 54px;">
                    @endif
                </div>
                <div class="ttd-line">{{ $namaPemilik }}</div>
                <div class="muted" style="margin-top: 2px;">Pengirim / Gudang</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen resmi ini diterbitkan oleh {{ $usahaData['nama_usaha'] ?? 'Sistem' }} • Ref: {{ $nomorSuratJalan }}
    </div>
</body>
</html>
