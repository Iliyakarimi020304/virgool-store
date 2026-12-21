<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => fake()->unique()->uuid(),
            'user_id' => null,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'recipient_name' => fake()->name(),
            'recipient_phone' => '09'.fake()->numerify('#########'),
            'province' => fake()->randomElement([
                'تهران',
                'اصفهان',
                'فارس',
                'خراسان رضوی',
                'آذربایجان شرقی',
                'گیلان',
                'مازندران',
            ]),
            'city' => fake()->city(),
            'shipping_address' => fake()->address(),
            'postal_code' => fake()->numerify('##########'),
            'subtotal_toman' => 1_000_000,
            'shipping_toman' => 0,
            'discount_toman' => 0,
            'total_toman' => 1_000_000,
            'paid_at' => null,
        ];
    }
}
