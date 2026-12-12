<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ingredient_id', 'purchase_date', 'quantity', 'total_price'])]
class Purchase extends Model
{
    use HasFactory;

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function processings(): HasMany
    {
        return $this->hasMany(Processing::class);
    }

    protected function casts(): array
    {
        return ['purchase_date' => 'date', 'quantity' => 'decimal:4', 'total_price' => 'decimal:2'];
    }
}
