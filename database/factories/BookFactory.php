<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => null,
            'title' => rtrim(fake()->sentence(3), '.'),
            'author_name' => fake()->name(),
            'first_publish_year' => fake()->numberBetween(1990, 2026),
            'synced_at' => null,
        ];
    }

    /** Buku yang seolah berasal dari Open Library. */
    public function external(): static
    {
        return $this->state(fn () => [
            'external_id' => '/works/OL'.fake()->unique()->numberBetween(10000, 99999).'W',
            'synced_at' => now()->subDay(),
        ]);
    }
}
