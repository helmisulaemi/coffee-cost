<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('processings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('output_ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('input_quantity', 18, 4)->unsigned();
            $table->decimal('output_quantity', 18, 4)->unsigned();
            $table->decimal('total_cost', 24, 8)->unsigned();
            $table->date('processing_date');
            $table->timestamps();
            $table->index(['output_ingredient_id', 'processing_date', 'created_at', 'id'], 'processings_latest_source_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('processings');
    }
};
