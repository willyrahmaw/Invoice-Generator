<?php

namespace App\Policies;

use App\Models\Pengeluaran;
use App\Models\User;

class PengeluaranPolicy
{
    public function view(User $user, Pengeluaran $pengeluaran): bool
    {
        return $user->punyaAksesUsaha($pengeluaran->usaha_id);
    }

    public function update(User $user, Pengeluaran $pengeluaran): bool
    {
        return $user->punyaAksesUsaha($pengeluaran->usaha_id);
    }

    public function delete(User $user, Pengeluaran $pengeluaran): bool
    {
        return ! $user->isStaf() && $pengeluaran->usaha?->user_id === $user->id;
    }
}
