<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colors', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('code')->unique();
            $table->timestamps();
        });
        Schema::create('size_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('size_guide_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('size_guide_id')->constrained()->restrictOnDelete();
            $table->string('us', 20);
            $table->string('uk', 20)->nullable();
            $table->string('eu', 20)->nullable();
            $table->decimal('cm', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['size_guide_id', 'us']);
            $table->unique(['id', 'size_guide_id']);
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_guide_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('slug')->unique();
            $table->unsignedInteger('price_piasters');
            $table->unsignedInteger('original_price_piasters')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['id', 'size_guide_id']);
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id');
            $table->foreignId('size_guide_id');
            $table->foreignId('color_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_guide_entry_id');
            $table->string('sku')->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
            $table->foreign(['product_id', 'size_guide_id'])->references(['id', 'size_guide_id'])->on('products')->cascadeOnDelete();
            $table->foreign(['size_guide_entry_id', 'size_guide_id'])->references(['id', 'size_guide_id'])->on('size_guide_entries')->restrictOnDelete();
            $table->unique(['product_id', 'color_id', 'size_guide_entry_id'], 'product_variant_combination_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('size_guide_entries');
        Schema::dropIfExists('size_guides');
        Schema::dropIfExists('colors');
    }
};
