<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purchase_id', 'output_ingredient_id', 'input_quantity', 'output_quantity', 'total_cost', 'processing_date'])]
class Processing extends Model
{
    use HasFactory;

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function outputIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'output_ingredient_id');
    }

    protected function casts(): array
    {
        return ['processing_date' => 'date', 'input_quantity' => 'decimal:4', 'output_quantity' => 'decimal:4', 'total_cost' => 'decimal:8'];
    }
}
