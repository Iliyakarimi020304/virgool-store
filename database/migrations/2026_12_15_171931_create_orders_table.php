<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('order_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('status')->default('pending')->index();
            $table->string('payment_status')->default('unpaid')->index();

            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->string('province');
            $table->string('city');
            $table->text('shipping_address');
            $table->string('postal_code', 20)->nullable();

            $table->unsignedBigInteger('subtotal_toman');
            $table->unsignedBigInteger('shipping_toman')->default(0);
            $table->unsignedBigInteger('discount_toman')->default(0);
            $table->unsignedBigInteger('total_toman');

            $table->timestamp('paid_at')->nullable();
            $table->index(['user_id', 'created_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
