<?php

namespace Database\Factories;

use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    protected $model = Visitor::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'nip' => fake()->optional()->numerify('##################'),
            'instansi_unit' => fake()->company(),
            'no_hp' => fake()->optional()->numerify('08##########'),
            'keperluan' => fake()->randomElement([
                'Mencari referensi',
                'Membaca di tempat',
                'Penelitian',
                'Keperluan dinas lainnya',
            ]),
        ];
    }
}
