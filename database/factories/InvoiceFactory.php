<?php

namespace Database\Factories;

use App\Enums\StatusInvoice;
use App\Enums\TipeDiskon;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(5, 50) * 100_000;

        return [
            'usaha_id' => Usaha::factory(),
            'klien_id' => Klien::factory(),
            'nomor_invoice' => 'INV/'.now()->format('Y/m').'/'.fake()->unique()->numerify('####'),
            'status' => StatusInvoice::BelumDibayar,
            'tanggal_terbit' => now()->subDays(5)->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
            'tanggal_bayar' => null,
            'token_publik' => Str::random(32),
            'publik_aktif' => true,
            'tipe_diskon' => TipeDiskon::Nominal,
            'nilai_diskon' => 0,
            'tarif_pajak' => 0,
            'subtotal' => $subtotal,
            'jumlah_diskon' => 0,
            'jumlah_pajak' => 0,
            'total' => $subtotal,
            'catatan' => 'Pembayaran dapat ditransfer ke rekening tertera.',
        ];
    }

    public function draf(): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_invoice' => null,
            'status' => StatusInvoice::Draf,
            'token_publik' => null,
            'tanggal_terbit' => null,
            'tanggal_jatuh_tempo' => null,
        ]);
    }

    public function lunas(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusInvoice::Lunas,
            'tanggal_bayar' => now()->toDateString(),
        ]);
    }

    public function terlambat(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusInvoice::BelumDibayar,
            'tanggal_terbit' => now()->subDays(20)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(5)->toDateString(),
            'tanggal_bayar' => null,
        ]);
    }

    public function batal(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusInvoice::Batal,
        ]);
    }
}
