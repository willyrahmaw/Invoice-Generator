<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $tanggal_berikutnya
 */
#[Fillable([
    'usaha_id',
    'klien_id',
    'judul',
    'frekuensi',
    'tanggal_berikutnya',
    'terakhir_dibuat_pada',
    'otomatis_terbit',
    'is_active',
    'template_invoice',
    'catatan',
    'items_json',
])]
class InvoiceBerulang extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_berikutnya' => 'date',
            'terakhir_dibuat_pada' => 'datetime',
            'otomatis_terbit' => 'boolean',
            'is_active' => 'boolean',
            'items_json' => 'array',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }

    public function klien(): BelongsTo
    {
        return $this->belongsTo(Klien::class);
    }
}
