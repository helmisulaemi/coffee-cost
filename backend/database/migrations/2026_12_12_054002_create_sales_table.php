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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->restrictOnDelete();
            $table->string('menu_name_snapshot');
            $table->date('sale_date');
            $table->unsignedInteger('quantity');
            $table->decimal('selling_price_snapshot', 18, 2)->unsigned();
            $table->decimal('unit_cost_snapshot', 24, 8)->unsigned();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['sale_date', 'menu_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
