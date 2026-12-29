<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $tanggal
 */
#[Fillable([
    'usaha_id',
    'kategori',
    'deskripsi',
    'tanggal',
    'nominal',
    'catatan',
])]
class Pengeluaran extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }

    /**
     * @return array<int, string>
     */
    public static function daftarKategori(): array
    {
        return [
            'Modal / Bahan Baku',
            'Ongkir / Pengiriman',
            'Operasional',
            'Gaji / Komisi',
            'Marketing / Iklan',
            'Lainnya',
        ];
    }
}
