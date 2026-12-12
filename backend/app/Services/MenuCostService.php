<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Processing;
use App\Models\Purchase;

class MenuCostService
{
    public function __construct(private readonly IngredientCostService $ingredientCost) {}

    public function status(Menu $menu): string
    {
        return $this->summary($menu)['status_label'];
    }

    /** @return array<string, mixed> */
    public function summary(Menu $menu): array
    {
        $menu->loadMissing('recipes.ingredient.purchases', 'recipes.ingredient.processings');

        return $this->calculate($menu->selling_price, $menu->recipes->map(fn ($recipe): array => [
            'ingredient' => $recipe->ingredient,
            'quantity' => $recipe->quantity,
        ])->all());
    }

    /** @param array<int, array{ingredient: Ingredient, quantity: string}> $recipes
     * @return array<string, mixed>
     */
    public function calculate(string $sellingPrice, array $recipes): array
    {
        $total = '0';
        $missing = [];
        $lines = [];
        foreach ($recipes as $recipe) {
            $ingredient = $recipe['ingredient'];
            $source = $this->ingredientCost->latestSource($ingredient);
            $unitCost = $this->ingredientCost->unitCost($ingredient);
            $subtotal = $unitCost === null ? null : bcmul($recipe['quantity'], $unitCost, 16);
            if ($subtotal === null) {
                $missing[] = $ingredient->name;
            } else {
                $total = bcadd($total, $subtotal, 16);
            }
            $lines[] = [
                'ingredient_id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'type' => $ingredient->type,
                'quantity' => $recipe['quantity'],
                'unit_cost' => $unitCost,
                'subtotal' => $subtotal,
                'source_type' => $source instanceof Purchase ? 'purchase' : ($source instanceof Processing ? 'processing' : null),
                'source_id' => $source?->id,
                'source_date' => $source instanceof Purchase ? $source->purchase_date->toDateString() : ($source instanceof Processing ? $source->processing_date->toDateString() : null),
            ];
        }

        $complete = $recipes !== [] && $missing === [];
        $cost = $complete ? $total : null;
        $profit = $complete ? bcsub($sellingPrice, $total, 16) : null;
        $margin = $profit !== null ? bcdiv(bcmul($profit, '100', 16), $sellingPrice, 16) : null;
        $status = ! $complete ? 'INCOMPLETE' : match (bccomp($profit, '0', 16)) {
            1 => 'PROFIT',
            -1 => 'LOSS',
            default => 'BREAK_EVEN',
        };

        return [
            'selling_price' => $sellingPrice,
            'recipe_count' => count($recipes),
            'recipes' => $lines,
            'missing_ingredients' => $missing,
            'cost' => $cost,
            'profit' => $profit,
            'margin_percent' => $margin,
            'status' => $status,
            'status_label' => match ($status) {
                'PROFIT' => 'Untung',
                'LOSS' => 'Rugi',
                'BREAK_EVEN' => 'Impas',
                default => 'Belum lengkap',
            },
        ];
    }
}
