<?php

namespace App\Policies;

use App\Models\Usaha;
use App\Models\User;

class UsahaPolicy
{
    public function view(User $user, Usaha $usaha): bool
    {
        return $usaha->user_id === $user->id;
    }

    public function update(User $user, Usaha $usaha): bool
    {
        return $usaha->user_id === $user->id;
    }
}
