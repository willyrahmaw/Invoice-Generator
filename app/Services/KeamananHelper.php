<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KeamananHelper
{
    /**
     * Netralkan karakter pemicu formula spreadsheet (=, +, -, @, tab, CR)
     * sebelum menulis sel ke file CSV.
     */
    public static function bersihkanSelCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');
        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$teks;
        }

        return $teks;
    }

    /**
     * Validasi dan simpan gambar tanda tangan PNG dari data URL base64 (maks 2 MB).
     */
    public static function simpanTtdBase64(string $dataUrl, string $folder, string $field = 'ttdDataUrl'): ?string
    {
        $prefix = 'data:image/png;base64,';
        if (! str_starts_with($dataUrl, $prefix)) {
            return null;
        }

        $encoded = substr($dataUrl, strlen($prefix));
        // Batasi panjang base64 sebelum decode (~2 MB binary <= 2.8 MB base64)
        if ($encoded === '' || strlen($encoded) > 3 * 1024 * 1024) {
            throw ValidationException::withMessages([
                $field => 'Ukuran tanda tangan maksimal 2 MB.',
            ]);
        }

        $binary = base64_decode($encoded, true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages([
                $field => 'Data tanda tangan tidak valid atau melebihi 2 MB.',
            ]);
        }

        $info = @getimagesizefromstring($binary);
        if ($info === false || ($info[2] ?? null) !== IMAGETYPE_PNG) {
            throw ValidationException::withMessages([
                $field => 'Gambar tanda tangan harus berupa file PNG yang valid.',
            ]);
        }

        $path = trim($folder, '/').'/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
