<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * @property Carbon|null $banned_at
 */
#[Fillable([
    'ip_address',
    'alasan',
    'sumber',
    'user_agent',
    'banned_at',
])]
class BannedIp extends Model
{
    protected function casts(): array
    {
        return [
            'banned_at' => 'datetime',
        ];
    }

    public static function apakahDiblokir(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        try {
            return self::where('ip_address', $ip)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public static function ban(string $ip, string $alasan, string $sumber = 'scripting_attack', ?string $userAgent = null): void
    {
        if ($ip === '') {
            return;
        }

        try {
            self::updateOrCreate(
                ['ip_address' => $ip],
                [
                    'alasan' => substr($alasan, 0, 255),
                    'sumber' => $sumber,
                    'user_agent' => $userAgent ? substr($userAgent, 0, 1000) : null,
                    'banned_at' => now(),
                ]
            );
        } catch (Throwable) {
            // Abaikan bila tabel belum tersedia saat migrasi awal
        }
    }
}
