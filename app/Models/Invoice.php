<?php

namespace App\Models;

use App\Enums\StatusInvoice;
use App\Enums\TemplateInvoice;
use App\Enums\TipeDiskon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $tanggal_terbit
 * @property Carbon|null $tanggal_jatuh_tempo
 * @property Carbon|null $tanggal_bayar
 */
#[Fillable([
    'usaha_id',
    'klien_id',
    'rekening_usaha_id',
    'nomor_invoice',
    'status',
    'tanggal_terbit',
    'tanggal_jatuh_tempo',
    'tanggal_bayar',
    'token_publik',
    'kode_unduh',
    'publik_aktif',
    'tipe_diskon',
    'nilai_diskon',
    'tarif_pajak',
    'subtotal',
    'jumlah_diskon',
    'jumlah_pajak',
    'total',
    'total_dibayar',
    'catatan',
    'ttd_path',
    'stempel_path',
    'template_invoice',
    'bukti_transfer_path',
    'bukti_transfer_catatan',
    'bukti_transfer_at',
    'snapshot_usaha',
    'snapshot_klien',
    'snapshot_rekening',
])]
class Invoice extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if (! $invoice->kode_unduh) {
                $invoice->kode_unduh = Str::random(24);
            }
        });

        static::retrieved(function (Invoice $invoice): void {
            if (! $invoice->kode_unduh) {
                $invoice->forceFill(['kode_unduh' => Str::random(24)])->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusInvoice::class,
            'tipe_diskon' => TipeDiskon::class,
            'tanggal_terbit' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_bayar' => 'date',
            'bukti_transfer_at' => 'datetime',
            'publik_aktif' => 'boolean',
            'nilai_diskon' => 'decimal:2',
            'tarif_pajak' => 'decimal:2',
            'subtotal' => 'integer',
            'jumlah_diskon' => 'integer',
            'jumlah_pajak' => 'integer',
            'total' => 'integer',
            'total_dibayar' => 'integer',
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

    public function items(): HasMany
    {
        return $this->hasMany(ItemInvoice::class)->orderBy('urutan');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(PembayaranInvoice::class)->latest('tanggal_bayar')->latest('id');
    }

    public function sisaTagihan(): int
    {
        return max(0, $this->total - $this->total_dibayar);
    }

    public function isTerlambat(): bool
    {
        return $this->status === StatusInvoice::BelumDibayar
            && $this->tanggal_jatuh_tempo !== null
            && $this->tanggal_jatuh_tempo->isBefore(today());
    }

    public function labelStatus(): string
    {
        if ($this->isTerlambat()) {
            return 'Terlambat';
        }

        return $this->status->label();
    }

    public function warnaBadgeStatus(): string
    {
        if ($this->isTerlambat()) {
            return 'rose';
        }

        return $this->status->warnaBadge();
    }

    public function namaKlienTampil(): string
    {
        if (! empty($this->snapshot_klien['nama'])) {
            return $this->snapshot_klien['nama'];
        }

        return $this->klien?->nama ?? 'Klien tidak diketahui';
    }

    public function sapaanKlien(): string
    {
        $jk = $this->snapshot_klien['jenis_kelamin'] ?? $this->klien?->jenis_kelamin;

        return match ($jk) {
            'L' => 'Bapak',
            'P' => 'Ibu',
            default => 'Bapak/Ibu',
        };
    }

    public function konfigurasiTemplate(): array
    {
        $kode = $this->template_invoice ?: ($this->usaha?->template_invoice ?? TemplateInvoice::KlasikNavy->value);
        $enum = TemplateInvoice::tryFrom($kode) ?? TemplateInvoice::KlasikNavy;

        return $enum->konfigurasi();
    }

    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', StatusInvoice::BelumDibayar)
            ->whereNotNull('tanggal_jatuh_tempo')
            ->whereDate('tanggal_jatuh_tempo', '<', today());
    }

    public function scopeBelumJatuhTempo(Builder $query): Builder
    {
        return $query->where('status', StatusInvoice::BelumDibayar)
            ->where(function (Builder $q): void {
                $q->whereNull('tanggal_jatuh_tempo')
                    ->orWhereDate('tanggal_jatuh_tempo', '>=', today());
            });
    }
}
