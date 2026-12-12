<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Processing>
 */
class ProcessingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'output_ingredient_id' => Ingredient::factory()->state(['type' => 'processed']),
            'input_quantity' => '1000',
            'output_quantity' => '950',
            'total_cost' => '20000',
            'processing_date' => '2026-12-10',
        ];
    }
}
