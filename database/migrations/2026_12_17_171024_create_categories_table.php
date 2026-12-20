<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        $existingNames = DB::table('products')
            ->select('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->map(fn (string $category): string => trim($category))
            ->filter()
            ->all();

        $categoryNames = array_unique(['رویه', 'بافت', 'پیراهن', 'شلوار', ...$existingNames]);
        $timestamp = now();

        DB::table('categories')->insertOrIgnore(array_map(
            fn (string $name): array => [
                'name' => $name,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            $categoryNames,
        ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
