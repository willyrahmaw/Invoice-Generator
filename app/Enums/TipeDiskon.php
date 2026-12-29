<?php

namespace App\Enums;

enum TipeDiskon: string
{
    case Persen = 'persen';
    case Nominal = 'nominal';

    public function label(): string
    {
        return match ($this) {
            self::Persen => 'Persen (%)',
            self::Nominal => 'Nominal (Rp)',
        };
    }
}
