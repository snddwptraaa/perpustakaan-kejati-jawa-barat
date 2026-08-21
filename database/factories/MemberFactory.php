<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'nip' => fake()->optional()->numerify('##################'),
            'instansi_unit' => fake()->optional()->company(),
            'no_hp' => fake()->optional()->numerify('08##########'),
            'aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['aktif' => false]);
    }
}
