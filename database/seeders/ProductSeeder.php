<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'slug' => 'overshirt-kavir',
                'sku_prefix' => 'OVK',
                'name' => 'اورشرت کتان کویر',
                'category' => 'رویه',
                'description' => 'اورشرت کتان با برش راحت و جیب‌های کاربردی؛ به‌تنهایی یا روی تی‌شرت، برای روزهای خنک پاییز.',
                'price_toman' => 3_250_000,
                'image_url' => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=1200&q=85',
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [
                    ['name' => 'خاکی', 'hex' => '#a89170', 'code' => 'KHAKI'],
                    ['name' => 'زیتونی', 'hex' => '#59644b', 'code' => 'OLIVE'],
                    ['name' => 'ذغالی', 'hex' => '#424440', 'code' => 'CHAR'],
                ],
            ],
            [
                'slug' => 'knit-damavand',
                'sku_prefix' => 'KDM',
                'name' => 'پلیور یقه‌گرد دماوند',
                'category' => 'بافت',
                'description' => 'پلیور بافت نرم با یقه‌گرد کلاسیک و فیت متعادل؛ مناسب پوشیدن به‌تنهایی یا زیر کت و اورشرت.',
                'price_toman' => 2_750_000,
                'image_url' => 'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?auto=format&fit=crop&w=1200&q=85',
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [
                    ['name' => 'استخوانی', 'hex' => '#e6e1d6', 'code' => 'BONE'],
                    ['name' => 'قهوه‌ای', 'hex' => '#806b5a', 'code' => 'BROWN'],
                    ['name' => 'سرمه‌ای', 'hex' => '#303744', 'code' => 'NAVY'],
                ],
            ],
            [
                'slug' => 'oxford-sepehr',
                'sku_prefix' => 'OXS',
                'name' => 'پیراهن آکسفورد سپهر',
                'category' => 'پیراهن',
                'description' => 'پیراهن آکسفورد پنبه‌ای با یقه مرتب و فرم کلاسیک؛ انتخابی همه‌کاره برای محل کار و قرارهای روزانه.',
                'price_toman' => 2_150_000,
                'image_url' => 'https://images.unsplash.com/photo-1620012253295-c15a3eec61e8?auto=format&fit=crop&w=1200&q=85',
                'sizes' => ['M', 'L', 'XL', 'XXL'],
                'colors' => [
                    ['name' => 'سفید', 'hex' => '#f6f4ef', 'code' => 'WHITE'],
                    ['name' => 'آبی روشن', 'hex' => '#a8bdc7', 'code' => 'SKY'],
                    ['name' => 'راه‌راه', 'hex' => '#d9d5ca', 'code' => 'STRIPE'],
                ],
            ],
            [
                'slug' => 'cotton-pants-arash',
                'sku_prefix' => 'CPA',
                'name' => 'شلوار کتان آرش',
                'category' => 'شلوار',
                'description' => 'شلوار کتان راسته با کمر راحت و قد کلاسیک؛ به‌سادگی با پیراهن یا تی‌شرت روزمره هماهنگ می‌شود.',
                'price_toman' => 2_450_000,
                'image_url' => 'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=1200&q=85',
                'sizes' => ['30', '32', '34', '36', '38'],
                'colors' => [
                    ['name' => 'ذغالی', 'hex' => '#454643', 'code' => 'CHAR'],
                    ['name' => 'شنی', 'hex' => '#b8a993', 'code' => 'SAND'],
                    ['name' => 'سرمه‌ای', 'hex' => '#303745', 'code' => 'NAVY'],
                ],
            ],
        ];

        foreach ($products as $productData) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $productData['slug']],
                [
                    'name' => $productData['name'],
                    'category' => $productData['category'],
                    'description' => $productData['description'],
                    'price_toman' => $productData['price_toman'],
                    'image_url' => $productData['image_url'],
                    'is_published' => true,
                ],
            );

            foreach ($productData['colors'] as $color) {
                foreach ($productData['sizes'] as $size) {
                    ProductVariant::query()->updateOrCreate(
                        ['sku' => "{$productData['sku_prefix']}-{$color['code']}-{$size}"],
                        [
                            'product_id' => $product->id,
                            'size' => $size,
                            'color_name' => $color['name'],
                            'color_hex' => $color['hex'],
                            'stock_quantity' => 3,
                        ],
                    );
                }
            }
        }
    }
}
