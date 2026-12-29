<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Usaha;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NomorInvoice
{
    /**
     * Hasilkan nomor invoice berikutnya untuk usaha pada bulan tanggal terbit.
     * Format: INV/YYYY/MM/0001 (urutan diulang tiap bulan, aman dari nomor ganda).
     */
    public function berikutnya(Usaha $usaha, CarbonInterface $tanggalTerbit): string
    {
        return DB::transaction(function () use ($usaha, $tanggalTerbit): string {
            $prefix = sprintf('INV/%s/', $tanggalTerbit->format('Y/m'));

            $nomorTerakhir = Invoice::where('usaha_id', $usaha->id)
                ->whereNotNull('nomor_invoice')
                ->where('nomor_invoice', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('nomor_invoice')
                ->value('nomor_invoice');

            $urutanBerikutnya = 1;

            if ($nomorTerakhir) {
                $bagianUrutan = (int) substr($nomorTerakhir, strlen($prefix));
                $urutanBerikutnya = $bagianUrutan + 1;
            }

            return sprintf('%s%04d', $prefix, $urutanBerikutnya);
        });
    }
}
