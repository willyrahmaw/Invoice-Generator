<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\ItemInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemInvoice>
 */
class ItemInvoiceFactory extends Factory
{
    public function definition(): array
    {
        $jumlah = fake()->randomElement([1, 1.5, 2, 3, 5]);
        $harga = fake()->numberBetween(2, 20) * 100_000;

        return [
            'invoice_id' => Invoice::factory(),
            'deskripsi' => fake()->sentence(3),
            'jumlah' => $jumlah,
            'satuan' => fake()->randomElement(['jam', 'paket', 'pcs', 'bulan']),
            'harga_satuan' => $harga,
            'subtotal' => (int) round($jumlah * $harga),
            'urutan' => 0,
        ];
    }
}
