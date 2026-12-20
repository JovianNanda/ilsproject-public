<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();
            $table->foreignId('color_id')
                ->constrained('colors')
                ->restrictOnDelete();
            $table->foreignId('size_id')
                ->constrained('sizes')
                ->restrictOnDelete();
            $table->string('sku', 60)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'color_id', 'size_id'], 'product_variants_unique_combination');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
