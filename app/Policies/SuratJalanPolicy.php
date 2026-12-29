<?php

namespace App\Policies;

use App\Models\SuratJalan;
use App\Models\User;

class SuratJalanPolicy
{
    public function view(User $user, SuratJalan $suratJalan): bool
    {
        return $user->usaha !== null && $user->usaha->id === $suratJalan->usaha_id;
    }

    public function update(User $user, SuratJalan $suratJalan): bool
    {
        return $user->usaha !== null && $user->usaha->id === $suratJalan->usaha_id;
    }

    public function delete(User $user, SuratJalan $suratJalan): bool
    {
        return ! $user->isStaf()
            && $user->usaha !== null
            && $user->usaha->id === $suratJalan->usaha_id;
    }
}
