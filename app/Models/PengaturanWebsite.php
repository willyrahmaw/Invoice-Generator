<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

#[Fillable([
    'nama_aplikasi',
    'tagline',
    'email_admin',
    'telepon_admin',
    'whatsapp_admin',
    'alamat_kantor',
    'logo_path',
    'footer_teks',
    'registrasi_terbuka',
])]
class PengaturanWebsite extends Model
{
    public const CACHE_KEY = 'pengaturan_website_aktif';

    protected function casts(): array
    {
        return [
            'registrasi_terbuka' => 'boolean',
        ];
    }

    public static function ambil(): self
    {
        try {
            return Cache::remember(self::CACHE_KEY, 300, function (): self {
                return self::first() ?? new self([
                    'nama_aplikasi' => config('app.name', 'InvoiceUsaha'),
                    'tagline' => 'Pembuatan invoice sederhana untuk usaha kecil Indonesia',
                    'registrasi_terbuka' => true,
                ]);
            });
        } catch (Throwable) {
            try {
                return self::first() ?? new self([
                    'nama_aplikasi' => config('app.name', 'InvoiceUsaha'),
                    'tagline' => 'Pembuatan invoice sederhana untuk usaha kecil Indonesia',
                    'registrasi_terbuka' => false,
                ]);
            } catch (Throwable) {
                return new self([
                    'nama_aplikasi' => config('app.name', 'InvoiceUsaha'),
                    'tagline' => 'Pembuatan invoice sederhana untuk usaha kecil Indonesia',
                    'registrasi_terbuka' => false,
                ]);
            }
        }
    }

    public static function segarkanCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
