<?php

namespace App\Policies;

use App\Models\Penawaran;
use App\Models\User;

class PenawaranPolicy
{
    public function view(User $user, Penawaran $penawaran): bool
    {
        return $user->usaha !== null && $user->usaha->id === $penawaran->usaha_id;
    }

    public function update(User $user, Penawaran $penawaran): bool
    {
        return $user->usaha !== null && $user->usaha->id === $penawaran->usaha_id;
    }

    public function delete(User $user, Penawaran $penawaran): bool
    {
        return ! $user->isStaf()
            && $user->usaha !== null
            && $user->usaha->id === $penawaran->usaha_id;
    }
}
