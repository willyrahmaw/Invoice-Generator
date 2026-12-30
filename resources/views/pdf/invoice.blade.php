@php
    use Illuminate\Support\Str;

    $usahaData = $invoice->snapshot_usaha ?? [
        'nama_usaha' => $invoice->usaha->nama_usaha,
        'nama_pemilik' => $invoice->usaha->user?->name,
        'alamat' => $invoice->usaha->alamat,
        'telepon' => $invoice->usaha->telepon,
        'email' => $invoice->usaha->email,
        'logo_path' => $invoice->usaha->logo_path,
    ];

    $klienData = $invoice->snapshot_klien ?? ($invoice->klien ? [
        'nama' => $invoice->klien->nama,
        'perusahaan' => $invoice->klien->perusahaan,
        'email' => $invoice->klien->email,
        'telepon' => $invoice->klien->telepon,
        'alamat' => $invoice->klien->alamat,
        'logo_path' => $invoice->klien->logo_path,
    ] : []);

    $klienLogoFullPath = ! empty($klienData['logo_path']) && file_exists(storage_path('app/public/' . $klienData['logo_path']))
        ? storage_path('app/public/' . $klienData['logo_path'])
        : null;

    $rekeningData = $invoice->snapshot_rekening ?? [
        'nama_bank' => $invoice->usaha->nama_bank,
        'no_rekening' => $invoice->usaha->no_rekening,
        'atas_nama_rekening' => $invoice->usaha->atas_nama_rekening,
        'qris_path' => $invoice->usaha->qris_path,
    ];
    $qrisRelPath = $rekeningData['qris_path'] ?? $invoice->usaha->qris_path;
    $qrisFullPath = ! empty($qrisRelPath) && file_exists(storage_path('app/public/' . $qrisRelPath))
        ? storage_path('app/public/' . $qrisRelPath)
        : null;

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

    $tpl = $invoice->konfigurasiTemplate();
    $tataLetak = $tpl['tata_letak'];
    $namaPemilik = $usahaData['nama_pemilik'] ?? ($invoice->usaha?->user?->name ?? ($usahaData['nama_usaha'] ?? ''));
    $tanggalTtd = $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y');

    $badgeStyle = match ($invoice->warnaBadgeStatus()) {
        'emerald' => 'background-color: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0;',
        'amber' => 'background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A;',
        'rose' => 'background-color: #FFF1F2; color: #9F1239; border: 1px solid #FECDD3;',
        'zinc' => 'background-color: #F4F4F5; color: #3F3F46; border: 1px solid #E4E4E7;',
        default => 'background-color: #F1F5F9; color: #334155; border: 1px solid #CBD5E1;',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->nomor_invoice ?? 'DRAF' }}</title>
    <style>
        @page { margin: {{ $tataLetak === 'modern-split' ? '0px' : '28px 32px' }}; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0F172A; line-height: 1.5; margin: 0; padding: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #475569; font-size: 10px; }
        .section-label { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #64748B; letter-spacing: 0.8px; margin-bottom: 4px; }
        .text-right, .items-table th.text-right { text-align: right; }
        .status-badge { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 9px; font-weight: bold; {{ $badgeStyle }} }
        .items-table { margin-top: 16px; border: {{ $tataLetak === 'korporat-grid' ? '1px solid #CBD5E1' : 'none' }}; border-top: {{ in_array($tataLetak, ['kreatif-kartu', 'minimalis', 'modern-split'], true) ? 'none' : '1px solid #CBD5E1' }}; border-bottom: {{ $tataLetak === 'kreatif-kartu' ? 'none' : '2px solid ' . ($tataLetak === 'modern-split' ? $tpl['aksen'] : '#CBD5E1') }}; }
        .items-table th { background-color: {{ in_array($tataLetak, ['minimalis', 'modern-split'], true) ? '#FFFFFF' : $tpl['utama'] }}; color: {{ in_array($tataLetak, ['minimalis', 'modern-split'], true) ? '#0F172A' : '#FFFFFF' }}; border-top: {{ $tataLetak === 'modern-split' ? '2px solid ' . $tpl['aksen'] : 'none' }}; border-bottom: {{ in_array($tataLetak, ['minimalis', 'modern-split'], true) ? '2px solid ' . $tpl['aksen'] : 'none' }}; font-size: 10px; font-weight: bold; text-align: left; padding: 8px 9px; }
        .items-table td { padding: 8px 9px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
        .cell-kotak { border-right: 1px solid #CBD5E1; }
        .row-zebra { background-color: #F8FAFC; }
        .summary-table { width: 48%; margin-left: 52%; margin-top: 14px; }
        .summary-table td, .summary-table-full td { padding: 4px 6px; }
        .summary-total td { border-top: 2px solid {{ $tpl['utama'] }}; color: {{ $tpl['utama'] }}; font-size: 13px; font-weight: bold; padding-top: 7px; }
        .box-rekening { padding: 11px 13px; background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; }
        .ttd-wrap { margin-top: 24px; text-align: right; }
        .ttd-box { display: inline-block; text-align: center; min-width: 170px; }
        .ttd-line { border-top: 1px solid #64748B; margin-top: 6px; padding-top: 4px; font-size: 10.5px; font-weight: bold; color: #0F172A; }
    </style>
</head>
<body>
    @if ($tataLetak === 'modern-split')
        <!-- GAYA 1: MODERN SPLIT BANNER -->
        <table>
            <tr>
                <td style="width: 58%; background-color: {{ $tpl['utama'] }}; color: #FFFFFF; padding: 26px 28px; vertical-align: middle;">
                    @if ($logoFullPath)
                        <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 44px; background: #FFFFFF; padding: 4px; border-radius: 6px; margin-bottom: 8px;"><br>
                    @endif
                    <div style="font-size: 18px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat'])) <div style="font-size: 10px; color: #E2E8F0; margin-top: 2px;">{{ $usahaData['alamat'] }}</div> @endif
                    @if (! empty($usahaData['telepon']) || ! empty($usahaData['email']))
                        <div style="font-size: 9.5px; color: #E2E8F0; margin-top: 3px;">{{ collect([$usahaData['telepon'] ?? null, $usahaData['email'] ?? null])->filter()->implode(' • ') }}</div>
                    @endif
                </td>
                <td style="width: 42%; background-color: #FFFFFF; padding: 0; text-align: right; vertical-align: top;">
                    <div style="height: 8px; background-color: {{ $tpl['aksen'] }};"></div>
                    <div style="padding: 20px 28px;">
                        <div style="font-size: 28px; font-weight: bold; color: {{ $tpl['utama'] }};">Invoice</div>
                        <span class="status-badge" style="margin-top: 4px;">{{ strtoupper($invoice->labelStatus()) }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <div style="padding: 22px 28px;">
            <table>
                <tr>
                    <td style="width: 55%; vertical-align: top;">
                        <div class="section-label">Tagihan Kepada</div>
                        @if ($klienLogoFullPath) <img src="{{ $klienLogoFullPath }}" alt="Logo Klien" style="max-height: 32px; margin-bottom: 4px;"><br> @endif
                        <strong style="font-size: 12px;">{{ $klienData['nama'] ?? 'Klien' }}</strong>
                        @if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif
                        @if (! empty($klienData['alamat'])) <div class="muted">{{ $klienData['alamat'] }}</div> @endif
                    </td>
                    <td style="width: 45%; text-align: right; vertical-align: top;">
                        <div class="muted">No. Invoice: <strong>{{ $invoice->nomor_invoice ?? 'DRAF' }}</strong></div>
                        <div class="muted" style="margin-top: 2px;">Tanggal Terbit: <strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                        <div class="muted" style="margin-top: 2px;">Jatuh Tempo: <strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                    </td>
                </tr>
            </table>

            @include('pdf.partials.tabel-dan-ringkasan')
        </div>
    @elseif ($tataLetak === 'kreatif-kartu')
        <!-- GAYA 2: KLEDO STYLE -->
        <table style="margin-bottom: 10px;">
            <tr>
                <td style="width: 35%; height: 6px; background-color: {{ $tpl['utama'] }};"></td>
                <td style="width: 20%; height: 6px; background-color: {{ $tpl['aksen'] }};"></td>
                <td style="width: 45%; height: 6px; background-color: transparent;"></td>
            </tr>
        </table>
        <table>
            <tr>
                <td style="width: 56%; vertical-align: top;">
                    @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 46px; margin-bottom: 6px;"><br> @endif
                    <div style="font-size: 16px; font-weight: bold; color: {{ $tpl['utama'] }};">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat'])) <div class="muted">{{ $usahaData['alamat'] }}</div> @endif
                </td>
                <td style="width: 44%; vertical-align: top;">
                    <div style="font-size: 22px; font-weight: bold; text-align: right; margin-bottom: 6px; letter-spacing: 1px; color: #0F172A;">INVOICE</div>
                    <table style="border: 1px solid #94A3B8; font-size: 10px;">
                        <tr style="border-bottom: 1px solid #94A3B8;">
                            <td style="padding: 4px 8px; border-right: 1px solid #94A3B8; color: #475569;">Invoice</td>
                            <td style="padding: 4px 8px; text-align: right; font-weight: bold;">{{ $invoice->nomor_invoice ?? 'DRAF' }}</td>
                        </tr>
                        <tr style="border-bottom: 1px solid #94A3B8;">
                            <td style="padding: 4px 8px; border-right: 1px solid #94A3B8; color: #475569;">Tanggal</td>
                            <td style="padding: 4px 8px; text-align: right;">{{ $invoice->tanggal_terbit?->translatedFormat('d/m/Y') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 8px; border-right: 1px solid #94A3B8; color: #475569;">Jatuh Tempo</td>
                            <td style="padding: 4px 8px; text-align: right;">{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d/m/Y') ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        @include('pdf.partials.tabel-dan-ringkasan')
    @elseif ($tataLetak === 'korporat-grid')
        <!-- GAYA 3: BENGKEL / KORPORAT FORMAL -->
        <table style="margin-bottom: 12px;">
            <tr>
                <td style="width: 70%; height: 6px; background-color: {{ $tpl['utama'] }};"></td>
                <td style="width: 30%; height: 6px; background-color: {{ $tpl['aksen'] }};"></td>
            </tr>
        </table>
        <table style="border-bottom: 2px solid {{ $tpl['utama'] }};">
            <tr>
                @if ($logoFullPath)
                    <td style="width: 68px; vertical-align: middle; padding-bottom: 10px; padding-right: 12px;">
                        <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 50px; max-width: 64px;">
                    </td>
                @endif
                <td style="vertical-align: middle; padding-bottom: 10px;">
                    <div style="font-size: 16px; font-weight: bold; text-transform: uppercase;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                    @if (! empty($usahaData['alamat'])) <div class="muted">{{ $usahaData['alamat'] }}</div> @endif
                    <div class="muted">{{ collect([$usahaData['telepon'] ?? null, $usahaData['email'] ?? null])->filter()->implode(' | ') }}</div>
                </td>
            </tr>
        </table>

        <table style="margin-top: 12px;">
            <tr>
                <td style="width: 45%; vertical-align: middle;">
                    <div style="font-size: 22px; font-weight: bold; color: {{ $tpl['utama'] }}; letter-spacing: 1px;">INVOICE</div>
                </td>
                <td style="width: 55%; text-align: right; vertical-align: middle;">
                    <span class="muted">NO. INVOICE: <strong>{{ $invoice->nomor_invoice ?? 'DRAF' }}</strong></span> &nbsp;|&nbsp;
                    <span class="muted">TANGGAL: <strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></span>
                </td>
            </tr>
        </table>

        <table style="margin-top: 10px; background-color: #F8FAFC; border: 1px solid #CBD5E1; font-size: 10px;">
            <tr>
                <td style="width: 50%; padding: 7px 10px; border-right: 1px solid #CBD5E1; vertical-align: top;">
                    <div><span class="muted">Kepada:</span> <strong>{{ $klienData['nama'] ?? 'Klien' }}</strong></div>
                    @if (! empty($klienData['perusahaan'])) <div class="muted">Perusahaan / Instansi: {{ $klienData['perusahaan'] }}</div> @endif
                </td>
                <td style="width: 50%; padding: 7px 10px; vertical-align: top;">
                    <div><span class="muted">Jatuh Tempo:</span> <strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                    @if (! empty($klienData['telepon']) || ! empty($klienData['alamat']))
                        <div class="muted">Kontak: {{ collect([$klienData['telepon'] ?? null, $klienData['alamat'] ?? null])->filter()->implode(' • ') }}</div>
                    @endif
                </td>
            </tr>
        </table>

        @include('pdf.partials.tabel-dan-ringkasan')
    @elseif ($tataLetak === 'eksekutif')
        <div style="text-align: center; padding: 16px; border-radius: 8px; background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-bottom: 2px solid {{ $tpl['aksen'] }};">
            @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 46px; margin-bottom: 6px;"><br> @endif
            <div style="font-size: 10px; font-weight: bold; letter-spacing: 3px; color: {{ $tpl['aksen'] }};">INVOICE</div>
            <div style="font-size: 17px; font-weight: bold; margin-top: 2px;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
            @if (! empty($usahaData['alamat'])) <div style="font-size: 10px; opacity: 0.85;">{{ $usahaData['alamat'] }}</div> @endif
            <div style="margin-top: 6px;"><span class="status-badge">{{ strtoupper($invoice->labelStatus()) }}</span></div>
        </div>

        <table style="margin-top: 14px;">
            <tr>
                <td style="width: 33%; padding-right: 6px; vertical-align: top;"><div class="box-rekening"><div class="section-label">Nomor Invoice</div><strong>{{ $invoice->nomor_invoice ?? 'DRAF' }}</strong></div></td>
                <td style="width: 34%; padding: 0 3px; vertical-align: top;"><div class="box-rekening"><div class="section-label">Kepada</div><strong>{{ $klienData['nama'] ?? 'Klien' }}</strong>@if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif</div></td>
                <td style="width: 33%; padding-left: 6px; vertical-align: top; text-align: right;"><div class="box-rekening"><div class="section-label">Tanggal</div><div class="muted">Terbit: <strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></div><div class="muted">Tempo: <strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></div></div></td>
            </tr>
        </table>

        @include('pdf.partials.tabel-dan-ringkasan')
    @elseif ($tataLetak === 'minimalis')
        <table style="border-bottom: 1.5px solid {{ $tpl['aksen'] }}; padding-bottom: 10px;">
            <tr>
                <td style="vertical-align: bottom; padding-bottom: 8px;">
                    <div style="font-size: 26px; color: {{ $tpl['utama'] }};">Invoice</div>
                    <div class="muted">{{ $invoice->nomor_invoice ?? 'DRAF' }} &bull; {{ strtoupper($invoice->labelStatus()) }}</div>
                </td>
                <td class="text-right" style="vertical-align: bottom; padding-bottom: 8px;">
                    @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 36px;"> @endif
                </td>
            </tr>
        </table>

        <table style="margin-top: 14px;">
            <tr>
                <td style="width: 26%; vertical-align: top;"><div class="section-label">Dari</div><strong>{{ $usahaData['nama_usaha'] ?? '-' }}</strong>@if (! empty($usahaData['telepon'])) <div class="muted">{{ $usahaData['telepon'] }}</div> @endif</td>
                <td style="width: 28%; vertical-align: top;"><div class="section-label">Kepada</div><strong>{{ $klienData['nama'] ?? 'Klien' }}</strong>@if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif</td>
                <td style="width: 23%; vertical-align: top;"><div class="section-label">Tanggal Terbit</div><strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></td>
                <td style="width: 23%; vertical-align: top; text-align: right;"><div class="section-label">Jatuh Tempo</div><strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></td>
            </tr>
        </table>

        @include('pdf.partials.tabel-dan-ringkasan')
    @else
        <div style="padding: 16px; border-radius: 8px; background-color: {{ $tpl['header_bg'] }}; color: {{ $tpl['header_text'] }}; border-bottom: 2px solid {{ $tpl['aksen'] }}; border-top: 4px solid {{ $tpl['utama'] }};">
            <table>
                <tr>
                    <td style="width: 60%; vertical-align: top;">
                        @if ($logoFullPath) <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: 50px; margin-bottom: 8px;"><br> @endif
                        <div style="font-size: 17px; font-weight: bold;">{{ $usahaData['nama_usaha'] ?? '-' }}</div>
                        @if (! empty($usahaData['alamat'])) <div class="muted" style="color: {{ $tpl['header_text'] }}; opacity: 0.85;">{!! nl2br(e($usahaData['alamat'])) !!}</div> @endif
                    </td>
                    <td style="width: 40%; text-align: right; vertical-align: top;">
                        <div style="font-size: 20px; font-weight: bold; color: {{ $tpl['gaya_header'] === 'blok' ? '#FFFFFF' : $tpl['utama'] }}; letter-spacing: 2px;">INVOICE</div>
                        <div style="font-size: 12px; font-weight: bold; margin-top: 4px;">{{ $invoice->nomor_invoice ?? 'DRAF' }}</div>
                        <span class="status-badge" style="margin-top: 6px;">{{ strtoupper($invoice->labelStatus()) }}</span>
                    </td>
                </tr>
            </table>
        </div>

        <table style="margin-top: 16px;">
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    <div class="section-label">Tagihan Kepada</div>
                    @if ($klienLogoFullPath) <img src="{{ $klienLogoFullPath }}" alt="Logo Klien" style="max-height: 36px; margin-bottom: 5px;"><br> @endif
                    <strong>{{ $klienData['nama'] ?? 'Klien' }}</strong>
                    @if (! empty($klienData['perusahaan'])) <div class="muted">{{ $klienData['perusahaan'] }}</div> @endif
                    @if (! empty($klienData['alamat'])) <div class="muted">{!! nl2br(e($klienData['alamat'])) !!}</div> @endif
                </td>
                <td style="width: 45%; text-align: right; vertical-align: top;">
                    <div class="muted">Tanggal Terbit: <strong>{{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                    <div class="muted" style="margin-top: 3px;">Jatuh Tempo: <strong>{{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</strong></div>
                </td>
            </tr>
        </table>

        @include('pdf.partials.tabel-dan-ringkasan')
    @endif
</body>
</html>
