<?php

namespace App\Console\Commands;

use App\Enums\StatusInvoice;
use App\Enums\TipeDiskon;
use App\Models\Invoice;
use App\Models\InvoiceBerulang;
use App\Services\HitungInvoice;
use App\Services\NomorInvoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProsesInvoiceBerulang extends Command
{
    protected $signature = 'invoice:proses-berulang';

    protected $description = 'Membuat invoice otomatis dari jadwal invoice berulang yang jatuh tempo hari ini';

    public function handle(HitungInvoice $hitungInvoice, NomorInvoice $nomorInvoice): int
    {
        $jumlahDiproses = 0;

        InvoiceBerulang::with(['usaha.user', 'klien'])
            ->where('is_active', true)
            ->whereDate('tanggal_berikutnya', '<=', today())
            ->chunkById(100, function ($jadwals) use (&$jumlahDiproses, $hitungInvoice, $nomorInvoice): void {
                foreach ($jadwals as $jadwal) {
                    /** @var InvoiceBerulang $jadwal */
                    $usaha = $jadwal->usaha;
                    $klien = $jadwal->klien;

                    if (! $usaha || ! $usaha->user?->is_active || ! $klien) {
                        continue;
                    }

                    $items = $jadwal->items_json ?? [];
                    if (count($items) === 0) {
                        continue;
                    }

                    try {
                        DB::transaction(function () use ($jadwal, $usaha, $klien, $items, $hitungInvoice, $nomorInvoice): void {
                $hasil = $hitungInvoice->hitung(
                    items: $items,
                    tipeDiskon: TipeDiskon::Nominal,
                    nilaiDiskon: 0,
                    tarifPajak: (float) $usaha->tarif_pajak_default,
                );

                $tanggalTerbit = today();
                $terbitkan = $jadwal->otomatis_terbit;

                $invoice = Invoice::create([
                    'usaha_id' => $usaha->id,
                    'klien_id' => $klien->id,
                    'nomor_invoice' => $terbitkan ? $nomorInvoice->berikutnya($usaha, $tanggalTerbit) : null,
                    'status' => $terbitkan ? StatusInvoice::BelumDibayar : StatusInvoice::Draf,
                    'tanggal_terbit' => $tanggalTerbit->toDateString(),
                    'tanggal_jatuh_tempo' => $tanggalTerbit->copy()->addDays(14)->toDateString(),
                    'token_publik' => $terbitkan ? Str::random(32) : null,
                    'publik_aktif' => true,
                    'tipe_diskon' => TipeDiskon::Nominal,
                    'nilai_diskon' => 0,
                    'tarif_pajak' => (float) $usaha->tarif_pajak_default,
                    'subtotal' => $hasil['subtotal'],
                    'jumlah_diskon' => $hasil['jumlah_diskon'],
                    'jumlah_pajak' => $hasil['jumlah_pajak'],
                    'total' => $hasil['total'],
                    'catatan' => $jadwal->catatan ?: $usaha->catatan_default,
                    'ttd_path' => $usaha->ttd_path,
                    'template_invoice' => $jadwal->template_invoice ?: $usaha->template_invoice,
                    'snapshot_usaha' => $terbitkan ? [
                        'nama_usaha' => $usaha->nama_usaha,
                        'nama_pemilik' => $usaha->user?->name,
                        'alamat' => $usaha->alamat,
                        'telepon' => $usaha->telepon,
                        'email' => $usaha->email,
                        'logo_path' => $usaha->logo_path,
                    ] : null,
                    'snapshot_klien' => $terbitkan ? [
                        'nama' => $klien->nama,
                        'jenis_kelamin' => $klien->jenis_kelamin,
                        'perusahaan' => $klien->perusahaan,
                        'email' => $klien->email,
                        'telepon' => $klien->telepon,
                        'alamat' => $klien->alamat,
                        'logo_path' => $klien->logo_path,
                    ] : null,
                    'snapshot_rekening' => $terbitkan ? [
                        'nama_bank' => $usaha->nama_bank,
                        'no_rekening' => $usaha->no_rekening,
                        'atas_nama_rekening' => $usaha->atas_nama_rekening,
                        'qris_path' => $usaha->qris_path,
                    ] : null,
                ]);

                foreach ($hasil['items'] as $itemData) {
                    $invoice->items()->create($itemData);
                }

                $tanggalBerikutnya = $jadwal->frekuensi === 'mingguan'
                    ? $jadwal->tanggal_berikutnya->copy()->addWeek()
                    : $jadwal->tanggal_berikutnya->copy()->addMonth();

                $jadwal->update([
                    'terakhir_dibuat_pada' => now(),
                    'tanggal_berikutnya' => $tanggalBerikutnya->toDateString(),
                ]);
                        });

                        $jumlahDiproses++;
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Gagal memproses jadwal invoice berulang.', [
                            'jadwal_id' => $jadwal->id,
                            'usaha_id' => $usaha->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("{$jumlahDiproses} jadwal invoice berulang berhasil diproses.");

        return self::SUCCESS;
    }
}
