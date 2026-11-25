<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colors', function (Blueprint $table): void {
            $table->foreignId('primary_color_id')->nullable()->constrained('colors')->restrictOnDelete();
            $table->foreignId('secondary_color_id')->nullable()->constrained('colors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('colors', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('secondary_color_id');
            $table->dropConstrainedForeignId('primary_color_id');
        });
    }
};
