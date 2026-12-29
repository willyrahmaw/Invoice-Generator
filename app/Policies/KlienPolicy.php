<?php

namespace App\Policies;

use App\Models\Klien;
use App\Models\User;

class KlienPolicy
{
    public function view(User $user, Klien $klien): bool
    {
        return $user->usaha?->id === $klien->usaha_id;
    }

    public function create(User $user): bool
    {
        return $user->usaha !== null;
    }

    public function update(User $user, Klien $klien): bool
    {
        return $user->usaha?->id === $klien->usaha_id;
    }

    public function delete(User $user, Klien $klien): bool
    {
        return ! $user->isStaf()
            && $user->usaha?->id === $klien->usaha_id
            && ! $klien->invoices()->exists();
    }
}
