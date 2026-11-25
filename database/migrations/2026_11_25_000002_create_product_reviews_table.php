<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author', 100);
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150);
            $table->text('body');
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });
        Schema::create('product_review_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_review_id')->constrained()->cascadeOnDelete();
            $table->string('voter_key', 64);
            $table->timestamps();
            $table->unique(['product_review_id', 'voter_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_review_votes');
        Schema::dropIfExists('product_reviews');
    }
};
