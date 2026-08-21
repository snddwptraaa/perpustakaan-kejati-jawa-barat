<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        $stok = fake()->numberBetween(1, 10);

        return [
            'category_id' => Category::factory(),
            'judul' => fake()->unique()->sentence(3),
            'penulis' => fake()->name(),
            'penerbit' => fake()->company(),
            'tahun_terbit' => fake()->numberBetween(2000, (int) now()->year),
            'isbn' => null,
            'no_klasifikasi' => null,
            'lokasi_rak' => 'R-'.$this->faker->numberBetween(1, 20),
            'stok' => $stok,
            'stok_tersedia' => $stok,
            'cover_image' => null,
            'archived_at' => null,
            'deskripsi' => fake()->optional()->paragraph(),
        ];
    }

    public function unavailable(): static
    {
        return $this->state([
            'stok_tersedia' => 0,
        ]);
    }

    public function archived(): static
    {
        return $this->state([
            'archived_at' => now(),
        ]);
    }
}
