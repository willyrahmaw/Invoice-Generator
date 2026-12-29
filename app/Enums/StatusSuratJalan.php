<?php

namespace App\Enums;

enum StatusSuratJalan: string
{
    case MenungguKirim = 'menunggu_kirim';
    case Dikirim = 'dikirim';
    case Diterima = 'diterima';

    public function label(): string
    {
        return match ($this) {
            self::MenungguKirim => 'Menunggu Kirim',
            self::Dikirim => 'Dikirim',
            self::Diterima => 'Diterima',
        };
    }

    public function warnaBadge(): string
    {
        return match ($this) {
            self::MenungguKirim => 'amber',
            self::Dikirim => 'slate',
            self::Diterima => 'emerald',
        };
    }
}
