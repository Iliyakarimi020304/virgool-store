<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['رویه', 'بافت', 'پیراهن', 'شلوار'] as $categoryName) {
            Category::query()->firstOrCreate(['name' => $categoryName]);
        }
    }
}
