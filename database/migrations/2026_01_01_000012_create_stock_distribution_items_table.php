<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_distribution_id')
                ->constrained('stock_distributions')
                ->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();
            $table->unsignedInteger('quantity_sent');
            $table->unsignedInteger('quantity_received')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['stock_distribution_id', 'product_variant_id'],
                'stock_distribution_items_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_distribution_items');
    }
};
