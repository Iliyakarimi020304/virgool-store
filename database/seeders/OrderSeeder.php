<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->where('stock_quantity', '>', 0)
            ->whereHas('product', fn ($query) => $query->where('is_published', true))
            ->first();

        if ($variant === null) {
            return;
        }

        $price = $variant->product->price_toman;
        $order = Order::query()->firstOrCreate(
            ['order_number' => '00000000-0000-4000-8000-000000000001'],
            [
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'recipient_name' => 'مشتری نمونه',
                'recipient_phone' => '09120000000',
                'province' => 'تهران',
                'city' => 'تهران',
                'shipping_address' => 'نشانی نمونه برای محیط توسعه',
                'postal_code' => '1111111111',
                'subtotal_toman' => $price,
                'shipping_toman' => 0,
                'discount_toman' => 0,
                'total_toman' => $price,
            ],
        );

        $order->items()->firstOrCreate(
            ['product_variant_id' => $variant->id],
            [
                'product_id' => $variant->product_id,
                'product_name' => $variant->product->name,
                'sku' => $variant->sku,
                'size' => $variant->size,
                'color_name' => $variant->color_name,
                'unit_price_toman' => $price,
                'quantity' => 1,
                'line_total_toman' => $price,
            ],
        );
    }
}
