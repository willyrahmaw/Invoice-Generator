<?php

namespace App\Services;

use App\Models\Penawaran;
use App\Models\Usaha;
use Carbon\CarbonInterface;

class NomorPenawaran
{
    public function berikutnya(Usaha $usaha, CarbonInterface $tanggal): string
    {
        $prefix = sprintf('QUO/%s/%s/', $tanggal->format('Y'), $tanggal->format('m'));

        $terakhir = Penawaran::where('usaha_id', $usaha->id)
            ->where('nomor_penawaran', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('nomor_penawaran')
            ->value('nomor_penawaran');

        $urutan = 1;
        if ($terakhir) {
            $bagianAkhir = (int) substr($terakhir, strlen($prefix));
            $urutan = $bagianAkhir + 1;
        }

        return $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
