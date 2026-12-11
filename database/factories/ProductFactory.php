<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'category' => fake()->randomElement(['رویه', 'بافت', 'پیراهن', 'شلوار']),
            'description' => fake()->paragraph(),
            'price_toman' => fake()->numberBetween(100_000, 10_000_000),
            'image_url' => fake()->imageUrl(),
            'is_published' => true,
        ];
    }
}
