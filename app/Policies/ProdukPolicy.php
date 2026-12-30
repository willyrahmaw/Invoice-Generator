<?php

namespace App\Policies;

use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    public function create(User $user): bool
    {
        return $user->usaha !== null;
    }

    public function update(User $user, Produk $produk): bool
    {
        return $user->usaha?->id === $produk->usaha_id;
    }

    public function delete(User $user, Produk $produk): bool
    {
        return ! $user->isStaf() && $user->usaha?->id === $produk->usaha_id;
    }
}
