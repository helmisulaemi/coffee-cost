<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'selling_price'])]
class Menu extends Model
{
    use HasFactory;

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    protected function casts(): array
    {
        return ['selling_price' => 'decimal:2'];
    }
}
