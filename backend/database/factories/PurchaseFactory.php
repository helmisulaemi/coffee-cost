<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ingredient_id' => Ingredient::factory(),
            'purchase_date' => '2026-12-09',
            'quantity' => '1000',
            'total_price' => '20000',
        ];
    }
}
