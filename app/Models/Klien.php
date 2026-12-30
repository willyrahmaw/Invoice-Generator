<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'usaha_id',
    'nama',
    'jenis_kelamin',
    'perusahaan',
    'email',
    'telepon',
    'alamat',
    'logo_path',
])]
class Klien extends Model
{
    use HasFactory;

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function sapaan(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Bapak',
            'P' => 'Ibu',
            default => 'Bapak/Ibu',
        };
    }
}
