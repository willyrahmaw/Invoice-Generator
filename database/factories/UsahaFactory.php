<?php

namespace Database\Factories;

use App\Models\Usaha;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Usaha>
 */
class UsahaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nama_usaha' => fake()->company(),
            'alamat' => fake()->address(),
            'telepon' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
            'nama_bank' => fake()->randomElement(['BCA', 'Mandiri', 'BRI', 'BNI']),
            'no_rekening' => fake()->numerify('##########'),
            'atas_nama_rekening' => fake()->name(),
            'catatan_default' => 'Terima kasih atas kepercayaan Anda. Mohon lakukan pembayaran sebelum tanggal jatuh tempo.',
            'tarif_pajak_default' => 0,
        ];
    }
}
