<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EmailResmi implements ValidationRule
{
    /**
     * Daftar domain email resmi yang diperbolehkan untuk pendaftaran publik.
     *
     * @var array<int, string>
     */
    public const DOMAIN_RESMI = [
        'gmail.com',
        'googlemail.com',
        'outlook.com',
        'outlook.co.id',
        'hotmail.com',
        'live.com',
        'yahoo.com',
        'yahoo.co.id',
        'ymail.com',
        'icloud.com',
        'me.com',
        'proton.me',
        'protonmail.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));
        $bagian = explode('@', $email);

        if (count($bagian) !== 2 || ! in_array($bagian[1], self::DOMAIN_RESMI, true)) {
            $fail('Email sementara (temp mail) tidak diperbolehkan.');
        }
    }
}
