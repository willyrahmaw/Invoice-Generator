<?php

namespace App\Enums;

enum StatusPenawaran: string
{
    case Draf = 'draf';
    case Terkirim = 'terkirim';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Terkirim => 'Terkirim',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    public function warnaBadge(): string
    {
        return match ($this) {
            self::Draf => 'slate',
            self::Terkirim => 'amber',
            self::Disetujui => 'emerald',
            self::Ditolak => 'rose',
        };
    }
}
