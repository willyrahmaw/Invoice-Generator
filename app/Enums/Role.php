<?php

namespace App\Enums;

enum Role: string
{
    case PemilikUsaha = 'pemilik_usaha';
    case Staf = 'staf';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::PemilikUsaha => 'Pemilik Usaha',
            self::Staf => 'Staf / Kasir',
            self::SuperAdmin => 'Super Admin',
        };
    }
}
