<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->json('tagline');
            $table->json('footer_description');
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('announcement_items', function (Blueprint $table): void {
            $table->id();
            $table->json('text');
            $table->string('icon')->nullable();
            $table->string('url', 2048)->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('social_links', function (Blueprint $table): void {
            $table->id();
            $table->string('platform')->unique();
            $table->string('url', 2048)->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_links');
        Schema::dropIfExists('announcement_items');
        Schema::dropIfExists('store_settings');
    }
};
