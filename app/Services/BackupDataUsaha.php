<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PembayaranInvoice;
use App\Models\Pengeluaran;
use App\Models\Penawaran;
use App\Models\SuratJalan;
use App\Models\Usaha;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class BackupDataUsaha
{
    public function buatArchive(Usaha $usaha): string
    {
        $usaha->loadMissing([
            'user',
            'kliens',
            'produks',
            'rekeningUsahas',
            'invoices.items',
            'invoices.klien',
            'invoices.pembayarans',
            'penawarans.items',
            'penawarans.klien',
            'suratJalans.items',
            'suratJalans.klien',
            'suratJalans.invoice',
            'pengeluarans',
        ]);

        $dirTemp = storage_path('app/private/backups');
        if (! is_dir($dirTemp)) {
            mkdir($dirTemp, 0755, true);
        }

        $zipPath = $dirTemp.'/backup-'.$usaha->id.'-'.Str::random(10).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP backup.');
        }

        // 1. README
        $readme = "BACKUP DATA USAHA - {$usaha->nama_usaha}\n"
            ."Dibuat pada: ".now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H:i')." WIB\n\n"
            ."Isi Arsip:\n"
            ."- folder laporan/ : 7 file laporan format CSV (UTF-8, pemisah ';') siap dibuka di Microsoft Excel.\n"
            ."- folder files/   : Seluruh file upload milik usaha (logo, QRIS, TTD, stempel, logo klien, bukti transfer).\n";
        $zip->addFromString('README.txt', $readme);

        // 2. Laporan CSV (Excel-ready)
        $this->tambahCsvLaporan($zip, $usaha);

        // 3. Seluruh File Milik Usaha
        $this->tambahSemuaFile($zip, $usaha);

        $zip->close();

        return $zipPath;
    }

    private function tambahCsvLaporan(ZipArchive $zip, Usaha $usaha): void
    {
        // 01. Rekap Invoice
        $zip->addFromString('laporan/01-rekap-invoice.csv', $this->buatCsv(
            ['Nomor Invoice', 'Tanggal Terbit', 'Jatuh Tempo', 'Klien', 'Status', 'Subtotal (Rp)', 'Diskon (Rp)', 'Pajak (Rp)', 'Total (Rp)', 'Sudah Dibayar (Rp)', 'Sisa Tagihan (Rp)', 'Tanggal Bayar', 'Catatan'],
            $usaha->invoices->map(fn (Invoice $inv) => [
                $inv->nomor_invoice ?? 'Draf #'.$inv->id,
                $inv->tanggal_terbit?->format('Y-m-d') ?? '-',
                $inv->tanggal_jatuh_tempo?->format('Y-m-d') ?? '-',
                $inv->namaKlienTampil(),
                $inv->labelStatus(),
                $inv->subtotal,
                $inv->jumlah_diskon,
                $inv->jumlah_pajak,
                $inv->total,
                $inv->total_dibayar,
                $inv->sisaTagihan(),
                $inv->tanggal_bayar?->format('Y-m-d') ?? '-',
                $inv->catatan ?? '',
            ])->all()
        ));

        // 02. Detail Item Invoice
        $barisItemInvoice = [];
        foreach ($usaha->invoices as $inv) {
            foreach ($inv->items as $item) {
                $barisItemInvoice[] = [
                    $inv->nomor_invoice ?? 'Draf #'.$inv->id,
                    $inv->namaKlienTampil(),
                    $item->deskripsi,
                    (float) $item->jumlah,
                    $item->satuan ?? '',
                    $item->harga_satuan,
                    $item->subtotal,
                ];
            }
        }
        $zip->addFromString('laporan/02-detail-item-invoice.csv', $this->buatCsv(
            ['Nomor Invoice', 'Klien', 'Deskripsi Item', 'Jumlah', 'Satuan', 'Harga Satuan (Rp)', 'Subtotal (Rp)'],
            $barisItemInvoice
        ));

        // 03. Riwayat Pembayaran Invoice
        $barisBayar = [];
        foreach ($usaha->invoices as $inv) {
            foreach ($inv->pembayarans as $bayar) {
                /** @var PembayaranInvoice $bayar */
                $barisBayar[] = [
                    $inv->nomor_invoice ?? 'Draf #'.$inv->id,
                    $inv->namaKlienTampil(),
                    $bayar->tanggal_bayar?->format('Y-m-d') ?? '-',
                    $bayar->jumlah,
                    $bayar->metode ?? '-',
                    $bayar->catatan ?? '',
                ];
            }
        }
        $zip->addFromString('laporan/03-pembayaran-invoice.csv', $this->buatCsv(
            ['Nomor Invoice', 'Klien', 'Tanggal Bayar', 'Jumlah (Rp)', 'Metode', 'Catatan'],
            $barisBayar
        ));

        // 04. Penawaran Harga
        $zip->addFromString('laporan/04-penawaran-harga.csv', $this->buatCsv(
            ['Nomor Penawaran', 'Tanggal', 'Berlaku Hingga', 'Klien', 'Status', 'Total (Rp)', 'Catatan Klien'],
            $usaha->penawarans->map(fn (Penawaran $quo) => [
                $quo->nomor_penawaran ?? 'Draf #'.$quo->id,
                $quo->tanggal_penawaran?->format('Y-m-d') ?? '-',
                $quo->berlaku_hingga?->format('Y-m-d') ?? '-',
                $quo->namaKlienTampil(),
                $quo->labelStatus(),
                $quo->total,
                $quo->catatan_klien ?? '',
            ])->all()
        ));

        // 05. Surat Jalan
        $zip->addFromString('laporan/05-surat-jalan.csv', $this->buatCsv(
            ['Nomor Surat Jalan', 'Ref Invoice', 'Tanggal Kirim', 'Penerima / Klien', 'Pakai Kurir', 'Ekspedisi', 'Nama Kurir', 'No Resi / Plat', 'Status'],
            $usaha->suratJalans->map(fn (SuratJalan $sj) => [
                $sj->nomor_surat_jalan,
                $sj->invoice?->nomor_invoice ?? '-',
                $sj->tanggal_kirim?->format('Y-m-d') ?? '-',
                $sj->namaKlienTampil(),
                $sj->pakai_kurir ? 'Ya' : 'Tidak',
                $sj->nama_ekspedisi ?? '-',
                $sj->nama_kurir ?? '-',
                $sj->no_resi_plat ?? '-',
                $sj->status->label(),
            ])->all()
        ));

        // 06. Daftar Klien
        $zip->addFromString('laporan/06-daftar-klien.csv', $this->buatCsv(
            ['Nama Klien', 'Perusahaan', 'Email', 'Telepon', 'Alamat'],
            $usaha->kliens->map(fn ($k) => [
                $k->nama,
                $k->perusahaan ?? '',
                $k->email ?? '',
                $k->telepon ?? '',
                $k->alamat ?? '',
            ])->all()
        ));

        // 07. Katalog Produk / Jasa
        $zip->addFromString('laporan/07-katalog-produk.csv', $this->buatCsv(
            ['Nama Produk / Jasa', 'Satuan', 'Harga Satuan (Rp)', 'Deskripsi'],
            $usaha->produks->map(fn ($p) => [
                $p->nama,
                $p->satuan ?? '',
                $p->harga_satuan,
                $p->deskripsi ?? '',
            ])->all()
        ));

        // 08. Catatan Pengeluaran
        $zip->addFromString('laporan/08-pengeluaran.csv', $this->buatCsv(
            ['Tanggal', 'Kategori', 'Deskripsi', 'Nominal (Rp)', 'Catatan'],
            $usaha->pengeluarans->map(fn (Pengeluaran $exp) => [
                $exp->tanggal?->format('Y-m-d') ?? '-',
                $exp->kategori,
                $exp->deskripsi,
                $exp->nominal,
                $exp->catatan ?? '',
            ])->all()
        ));
    }

    private function tambahSemuaFile(ZipArchive $zip, Usaha $usaha): void
    {
        $disk = Storage::disk('public');
        $sudahDitambah = [];

        $tambah = function (?string $relPath, string $targetFolder) use ($zip, $disk, &$sudahDitambah): void {
            if (! $relPath || isset($sudahDitambah[$relPath]) || ! $disk->exists($relPath)) {
                return;
            }

            $isi = $disk->get($relPath);
            $namaFile = basename($relPath);
            $zip->addFromString('files/'.$targetFolder.'/'.$namaFile, $isi);
            $sudahDitambah[$relPath] = true;
        };

        // File Usaha
        $tambah($usaha->logo_path, 'usaha');
        $tambah($usaha->qris_path, 'usaha');
        $tambah($usaha->ttd_path, 'usaha');
        $tambah($usaha->stempel_path, 'usaha');

        // File Logo Klien
        foreach ($usaha->kliens as $klien) {
            $tambah($klien->logo_path, 'klien');
        }

        // File pada Invoice (TTD, Stempel, Bukti Transfer)
        foreach ($usaha->invoices as $inv) {
            $tambah($inv->ttd_path, 'invoice');
            $tambah($inv->stempel_path, 'invoice');
            $tambah($inv->bukti_transfer_path, 'bukti-transfer');
        }

        // File pada Penawaran & Surat Jalan
        foreach ($usaha->penawarans as $quo) {
            $tambah($quo->ttd_path, 'penawaran');
            $tambah($quo->stempel_path, 'penawaran');
        }

        foreach ($usaha->suratJalans as $sj) {
            $tambah($sj->ttd_path, 'surat-jalan');
            $tambah($sj->stempel_path, 'surat-jalan');
        }
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function buatCsv(array $header, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $header, ';');

        foreach ($rows as $row) {
            fputcsv($stream, array_map([KeamananHelper::class, 'bersihkanSelCsv'], $row), ';');
        }

        rewind($stream);
        $konten = stream_get_contents($stream);
        fclose($stream);

        return $konten === false ? '' : $konten;
    }
}
