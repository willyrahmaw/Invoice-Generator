<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'usaha_id',
    'nama',
    'satuan',
    'harga_satuan',
    'deskripsi',
])]
class Produk extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'integer',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }
}
