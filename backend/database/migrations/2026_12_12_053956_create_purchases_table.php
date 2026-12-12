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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->date('purchase_date');
            $table->decimal('quantity', 18, 4)->unsigned();
            $table->decimal('total_price', 18, 2)->unsigned();
            $table->timestamps();
            $table->index(['ingredient_id', 'purchase_date', 'created_at', 'id'], 'purchases_latest_source_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
