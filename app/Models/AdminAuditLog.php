<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'admin_id',
    'target_user_id',
    'aksi',
    'catatan',
    'ip_address',
])]
class AdminAuditLog extends Model
{
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function labelAksi(): string
    {
        return match ($this->aksi) {
            'nonaktifkan_akun' => 'Nonaktifkan Akun',
            'aktifkan_akun' => 'Aktifkan Akun',
            'bulk_nonaktifkan_akun' => 'Nonaktifkan Massal',
            'bulk_aktifkan_akun' => 'Aktifkan Massal',
            'bulk_kirim_verifikasi' => 'Kirim Verifikasi Massal',
            'kirim_ulang_verifikasi' => 'Kirim Ulang Verifikasi',
            'kirim_reset_password' => 'Kirim Reset Password',
            'retry_job' => 'Coba Ulang Antrean',
            'ubah_pengumuman' => 'Ubah Pengumuman Sistem',
            default => $this->aksi,
        };
    }
}
