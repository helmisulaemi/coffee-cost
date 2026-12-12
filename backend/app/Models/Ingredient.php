<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'unit'])]
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->orderByDesc('purchase_date')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function processings(): HasMany
    {
        return $this->hasMany(Processing::class, 'output_ingredient_id')->orderByDesc('processing_date')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}
