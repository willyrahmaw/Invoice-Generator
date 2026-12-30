<?php

namespace App\Models;

use App\Enums\StatusPenawaran;
use App\Enums\TemplateInvoice;
use App\Enums\TipeDiskon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $tanggal_penawaran
 * @property Carbon|null $berlaku_hingga
 */
#[Fillable([
    'usaha_id',
    'klien_id',
    'rekening_usaha_id',
    'invoice_id',
    'nomor_penawaran',
    'status',
    'tanggal_penawaran',
    'berlaku_hingga',
    'tipe_diskon',
    'nilai_diskon',
    'tarif_pajak',
    'subtotal',
    'jumlah_diskon',
    'jumlah_pajak',
    'total',
    'catatan',
    'catatan_klien',
    'direspon_at',
    'template_invoice',
    'ttd_path',
    'stempel_path',
    'token_publik',
    'kode_unduh',
    'publik_aktif',
    'snapshot_usaha',
    'snapshot_klien',
    'snapshot_rekening',
])]
class Penawaran extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Penawaran $penawaran): void {
            if (! $penawaran->kode_unduh) {
                $penawaran->kode_unduh = Str::random(24);
            }
        });

        static::retrieved(function (Penawaran $penawaran): void {
            if (! $penawaran->kode_unduh) {
                $penawaran->forceFill(['kode_unduh' => Str::random(24)])->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusPenawaran::class,
            'tipe_diskon' => TipeDiskon::class,
            'tanggal_penawaran' => 'date',
            'berlaku_hingga' => 'date',
            'direspon_at' => 'datetime',
            'publik_aktif' => 'boolean',
            'nilai_diskon' => 'decimal:2',
            'tarif_pajak' => 'decimal:2',
            'snapshot_usaha' => 'array',
            'snapshot_klien' => 'array',
            'snapshot_rekening' => 'array',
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

    public function rekeningUsaha(): BelongsTo
    {
        return $this->belongsTo(RekeningUsaha::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPenawaran::class)->orderBy('urutan')->orderBy('id');
    }

    public function isKedaluwarsa(): bool
    {
        return $this->status === StatusPenawaran::Terkirim
            && $this->berlaku_hingga !== null
            && $this->berlaku_hingga->isBefore(now()->startOfDay());
    }

    public function labelStatus(): string
    {
        if ($this->isKedaluwarsa()) {
            return 'Kedaluwarsa';
        }

        return $this->status->label();
    }

    public function warnaBadgeStatus(): string
    {
        if ($this->isKedaluwarsa()) {
            return 'rose';
        }

        return $this->status->warnaBadge();
    }

    public function namaKlienTampil(): string
    {
        if ($this->klien?->nama) {
            return $this->klien->nama;
        }

        return $this->snapshot_klien['nama'] ?? 'Tanpa Klien';
    }

    /**
     * @return array{nama: string, kategori: string, grup: string, tata_letak: string, gaya_header: string, gaya_tabel: string, utama: string, aksen: string, header_bg: string, header_text: string, tabel_bg: string, tabel_text: string}
     */
    public function konfigurasiTemplate(): array
    {
        $enum = TemplateInvoice::tryFrom((string) $this->template_invoice) ?? TemplateInvoice::KlasikNavy;

        return $enum->konfigurasi();
    }
}
