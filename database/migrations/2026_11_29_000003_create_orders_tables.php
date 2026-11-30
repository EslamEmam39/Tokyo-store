<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('governorate_id')->constrained()->restrictOnDelete();
            $table->string('code');
            $table->json('name');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['governorate_id', 'code']);
            $table->index(['governorate_id', 'is_active']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('checkout_key_hash', 64)->unique();
            $table->string('guest_access_token_hash', 64)->nullable()->unique();
            $table->string('status')->default('pending');
            $table->string('payment_method');
            $table->string('payment_status')->default('pending');
            $table->char('currency', 3)->default('EGP');
            $table->unsignedBigInteger('subtotal_piasters');
            $table->unsignedBigInteger('discount_piasters')->default(0);
            $table->unsignedBigInteger('shipping_piasters');
            $table->unsignedBigInteger('total_piasters');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('order_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->json('city_name');
            $table->json('governorate_name');
            $table->string('contact_email');
            $table->string('contact_phone', 30);
            $table->string('recipient_name');
            $table->string('district')->nullable();
            $table->string('street_address');
            $table->string('building')->nullable();
            $table->string('apartment')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->json('product_name');
            $table->json('brand_name');
            $table->json('color_name');
            $table->string('size_us', 20);
            $table->string('sku');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_piasters');
            $table->unsignedBigInteger('line_total_piasters');
            $table->timestamps();
            $table->unique(['order_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cities');
    }
};
