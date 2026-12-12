<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Model;

class IngredientCostService
{
    public function latestSource(Ingredient $ingredient): ?Model
    {
        return $ingredient->type === 'raw'
            ? $ingredient->purchases->first()
            : $ingredient->processings->first();
    }

    public function unitCost(Ingredient $ingredient): ?string
    {
        $source = $this->latestSource($ingredient);
        if ($source instanceof Purchase) {
            return bcdiv($source->total_price, $source->quantity, 16);
        }
        if ($source instanceof Processing) {
            return bcdiv($source->total_cost, $source->output_quantity, 16);
        }

        return null;
    }

    /** @return array<int, array<string, int|string>> */
    public function history(Ingredient $ingredient): array
    {
        if ($ingredient->type === 'raw') {
            return $ingredient->purchases->map(fn (Purchase $purchase): array => [
                'source_id' => $purchase->id,
                'source_type' => 'purchase',
                'date' => $purchase->purchase_date->toDateString(),
                'quantity' => $purchase->quantity,
                'total' => $purchase->total_price,
                'cost' => bcdiv($purchase->total_price, $purchase->quantity, 16),
            ])->all();
        }

        return $ingredient->processings->map(fn (Processing $processing): array => [
            'source_id' => $processing->id,
            'source_type' => 'processing',
            'date' => $processing->processing_date->toDateString(),
            'quantity' => $processing->output_quantity,
            'total' => $processing->total_cost,
            'cost' => bcdiv($processing->total_cost, $processing->output_quantity, 16),
            'description' => 'Pengolahan '.$this->formatQuantity($processing->input_quantity).' g '
                .mb_strtolower($processing->purchase->ingredient->name).' menjadi '
                .$this->formatQuantity($processing->output_quantity).' g '.mb_strtolower($ingredient->name).'.',
        ])->all();
    }

    private function formatQuantity(string $quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 4, ',', '.'), '0'), ',');
    }
}
