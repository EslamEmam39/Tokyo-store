<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('active_theme', 32)->default('default');
            $table->timestamp('theme_starts_at')->nullable();
            $table->timestamp('theme_ends_at')->nullable();
            $table->string('theme_promo_text')->nullable();
            $table->string('theme_promo_code', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn(['active_theme', 'theme_starts_at', 'theme_ends_at', 'theme_promo_text', 'theme_promo_code']);
        });
    }
};
