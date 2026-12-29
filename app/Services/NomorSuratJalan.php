<?php

namespace App\Services;

use App\Models\SuratJalan;
use App\Models\Usaha;
use Carbon\CarbonInterface;

class NomorSuratJalan
{
    public function berikutnya(Usaha $usaha, CarbonInterface $tanggal): string
    {
        $prefix = sprintf('SJ/%s/%s/', $tanggal->format('Y'), $tanggal->format('m'));

        $terakhir = SuratJalan::where('usaha_id', $usaha->id)
            ->where('nomor_surat_jalan', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('nomor_surat_jalan')
            ->value('nomor_surat_jalan');

        $urutan = 1;
        if ($terakhir) {
            $bagianAkhir = (int) substr($terakhir, strlen($prefix));
            $urutan = $bagianAkhir + 1;
        }

        return $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
