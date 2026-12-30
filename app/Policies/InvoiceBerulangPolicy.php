<?php

namespace App\Policies;

use App\Models\InvoiceBerulang;
use App\Models\User;

class InvoiceBerulangPolicy
{
    public function create(User $user): bool
    {
        return $user->usaha !== null;
    }

    public function update(User $user, InvoiceBerulang $jadwal): bool
    {
        return $user->usaha?->id === $jadwal->usaha_id;
    }

    public function delete(User $user, InvoiceBerulang $jadwal): bool
    {
        return ! $user->isStaf() && $user->usaha?->id === $jadwal->usaha_id;
    }
}
