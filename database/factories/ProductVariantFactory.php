<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('???-####')),
            'size' => fake()->randomElement(['M', 'L', 'XL', 'XXL']),
            'color_name' => fake()->randomElement(['مشکی', 'کرم', 'زیتونی']),
            'color_hex' => fake()->randomElement(['#252525', '#d8c6a9', '#68735a']),
            'stock_quantity' => fake()->numberBetween(0, 20),
        ];
    }
}
