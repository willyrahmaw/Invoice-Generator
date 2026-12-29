<?php

namespace App\Enums;

enum StatusInvoice: string
{
    case Draf = 'draf';
    case BelumDibayar = 'belum_dibayar';
    case Lunas = 'lunas';
    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::BelumDibayar => 'Belum Dibayar',
            self::Lunas => 'Lunas',
            self::Batal => 'Batal',
        };
    }

    public function warnaBadge(): string
    {
        return match ($this) {
            self::Draf => 'slate',
            self::BelumDibayar => 'amber',
            self::Lunas => 'emerald',
            self::Batal => 'zinc',
        };
    }
}
