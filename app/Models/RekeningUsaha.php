<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'usaha_id',
    'nama_bank',
    'no_rekening',
    'atas_nama_rekening',
    'is_utama',
])]
class RekeningUsaha extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }

    public function labelTampil(): string
    {
        $teks = trim($this->nama_bank.' - '.$this->no_rekening);
        if ($this->atas_nama_rekening) {
            $teks .= ' (a.n. '.$this->atas_nama_rekening.')';
        }

        return $teks;
    }
}
