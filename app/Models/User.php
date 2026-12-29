<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'usaha_aktif_id', 'is_active', 'last_login_at', 'alasan_nonaktif', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function usahas(): HasMany
    {
        return $this->hasMany(Usaha::class)->orderBy('id');
    }

    public function usahaStaf(): BelongsToMany
    {
        return $this->belongsToMany(Usaha::class, 'usaha_users')
            ->withPivot('jabatan')
            ->withTimestamps();
    }

    public function usahaAktif(): BelongsTo
    {
        return $this->belongsTo(Usaha::class, 'usaha_aktif_id');
    }

    public function usaha(): HasOne
    {
        return $this->hasOne(Usaha::class);
    }

    public function getRelationValue($key)
    {
        if ($key === 'usaha') {
            if ($this->isStaf()) {
                return $this->usahaAktif()->first() ?? $this->usahaStaf()->first();
            }

            if ($this->usaha_aktif_id) {
                $aktif = $this->getRelationValue('usahaAktif');
                if ($aktif && $aktif->user_id === $this->id) {
                    return $aktif;
                }
            }
        }

        return parent::getRelationValue($key);
    }

    public function punyaAksesUsaha(int $usahaId): bool
    {
        return $this->usaha?->id === $usahaId;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isPemilikUsaha(): bool
    {
        return $this->role === Role::PemilikUsaha;
    }

    public function isStaf(): bool
    {
        return $this->role === Role::Staf;
    }
}
