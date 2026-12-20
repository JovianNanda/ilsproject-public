<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')
                ->constrained('stock_opnames')
                ->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();
            $table->unsignedInteger('system_quantity');
            $table->unsignedInteger('physical_quantity');
            $table->integer('difference');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['stock_opname_id', 'product_variant_id'],
                'stock_opname_items_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
    }
};
