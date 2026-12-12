<?php

namespace App\Services;

use App\Models\Menu;

class MenuCostService
{
    public function __construct(private readonly IngredientCostService $ingredientCost) {}

    public function status(Menu $menu): string
    {
        $menu->loadMissing('recipes.ingredient.purchases', 'recipes.ingredient.processings');
        if ($menu->recipes->isEmpty()) {
            return 'Belum lengkap';
        }

        $total = '0';
        foreach ($menu->recipes as $recipe) {
            $cost = $this->ingredientCost->unitCost($recipe->ingredient);
            if ($cost === null) {
                return 'Belum lengkap';
            }
            $total = bcadd($total, bcmul($recipe->quantity, $cost, 16), 16);
        }

        return match (bccomp($menu->selling_price, $total, 12)) {
            1 => 'Untung',
            -1 => 'Rugi',
            default => 'Impas',
        };
    }
}
