<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receivings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 50)->unique();
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();
            $table->foreignId('received_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('received_at');
            $table->string('source_note', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receivings');
    }
};
