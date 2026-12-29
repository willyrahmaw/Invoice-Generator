<?php

namespace Database\Factories;

use App\Models\Klien;
use App\Models\Usaha;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Klien>
 */
class KlienFactory extends Factory
{
    public function definition(): array
    {
        return [
            'usaha_id' => Usaha::factory(),
            'nama' => fake()->name(),
            'perusahaan' => fake()->company(),
            'email' => fake()->safeEmail(),
            'telepon' => fake()->phoneNumber(),
            'alamat' => fake()->address(),
        ];
    }
}
