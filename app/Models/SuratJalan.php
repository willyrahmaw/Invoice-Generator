<?php

namespace App\Models;

use App\Enums\StatusSuratJalan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $tanggal_kirim
 */
#[Fillable([
    'usaha_id',
    'invoice_id',
    'klien_id',
    'nomor_surat_jalan',
    'token_publik',
    'status',
    'tanggal_kirim',
    'pakai_kurir',
    'nama_ekspedisi',
    'nama_kurir',
    'no_resi_plat',
    'alamat_tujuan',
    'catatan',
    'ttd_path',
    'stempel_path',
    'snapshot_usaha',
    'snapshot_klien',
])]
class SuratJalan extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (SuratJalan $suratJalan): void {
            if (! $suratJalan->token_publik) {
                $suratJalan->token_publik = Str::random(32);
            }
        });

        static::retrieved(function (SuratJalan $suratJalan): void {
            if (! $suratJalan->token_publik) {
                $suratJalan->forceFill(['token_publik' => Str::random(32)])->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusSuratJalan::class,
            'tanggal_kirim' => 'date',
            'pakai_kurir' => 'boolean',
            'snapshot_usaha' => 'array',
            'snapshot_klien' => 'array',
        ];
    }

    public function usaha(): BelongsTo
    {
        return $this->belongsTo(Usaha::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function klien(): BelongsTo
    {
        return $this->belongsTo(Klien::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemSuratJalan::class)->orderBy('urutan')->orderBy('id');
    }

    public function namaKlienTampil(): string
    {
        if ($this->klien?->nama) {
            return $this->klien->nama;
        }

        return $this->snapshot_klien['nama'] ?? 'Penerima';
    }
}
