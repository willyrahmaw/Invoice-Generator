<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'nama_usaha',
    'alamat',
    'telepon',
    'email',
    'logo_path',
    'qris_path',
    'nama_bank',
    'no_rekening',
    'atas_nama_rekening',
    'ttd_path',
    'stempel_path',
    'catatan_default',
    'tarif_pajak_default',
    'template_invoice',
])]
class Usaha extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Usaha $usaha): void {
            $user = $usaha->user;
            if ($user && ! $user->usaha_aktif_id) {
                $user->update(['usaha_aktif_id' => $usaha->id]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'tarif_pajak_default' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kliens(): HasMany
    {
        return $this->hasMany(Klien::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function produks(): HasMany
    {
        return $this->hasMany(Produk::class);
    }

    public function invoiceBerulangs(): HasMany
    {
        return $this->hasMany(InvoiceBerulang::class);
    }

    public function rekeningUsahas(): HasMany
    {
        return $this->hasMany(RekeningUsaha::class)->orderByDesc('is_utama')->orderBy('id');
    }

    public function penawarans(): HasMany
    {
        return $this->hasMany(Penawaran::class);
    }

    public function suratJalans(): HasMany
    {
        return $this->hasMany(SuratJalan::class);
    }

    public function pengeluarans(): HasMany
    {
        return $this->hasMany(Pengeluaran::class);
    }

    public function stafs(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'usaha_users')
            ->withPivot('jabatan')
            ->withTimestamps();
    }
}
