<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class IngredientService
{
    public function __construct(
        private readonly IngredientCostService $cost,
        private readonly MenuCostService $menuCost,
    ) {}

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $paginator = Ingredient::query()
            ->with(['purchases', 'processings'])
            ->withExists(['purchases', 'processings', 'recipes'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['unit'] ?? null, fn ($query, $unit) => $query->where('unit', $unit))
            ->when($filters['cost'] ?? null, function ($query, $cost): void {
                $available = fn ($query) => $query->where(fn ($query) => $query->where('type', 'raw')->whereHas('purchases'))
                    ->orWhere(fn ($query) => $query->where('type', 'processed')->whereHas('processings'));
                $cost === 'available' ? $query->where($available) : $query->whereNot($available);
            })
            ->orderBy('name')->orderBy('id')->paginate(10);

        return $paginator->through(fn (Ingredient $ingredient): array => $this->present($ingredient));
    }

    /** @param array{name: string, type: string, unit: string} $values
     * @return array<string, mixed>
     */
    public function create(array $values): array
    {
        return $this->present(Ingredient::query()->create($values));
    }

    /** @return array<string, mixed> */
    public function detail(Ingredient $ingredient): array
    {
        $ingredient->load([
            'purchases',
            'processings.purchase.ingredient',
            'recipes.menu.recipes.ingredient.purchases',
            'recipes.menu.recipes.ingredient.processings',
        ])->loadExists(['purchases', 'processings', 'recipes']);

        return $this->present($ingredient, true);
    }

    /** @param array{name: string, type: string, unit: string} $values
     * @return array<string, mixed>
     */
    public function update(Ingredient $ingredient, array $values): array
    {
        if ($this->isReferenced($ingredient)
            && ($values['type'] !== $ingredient->type || $values['unit'] !== $ingredient->unit)) {
            throw ValidationException::withMessages(['type' => 'Jenis dan satuan terkunci karena bahan sudah digunakan.']);
        }

        $ingredient->update($values);

        return $this->detail($ingredient);
    }

    public function delete(int $id): void
    {
        $ingredient = Ingredient::query()->findOrFail($id);
        if ($this->isReferenced($ingredient)) {
            throw ValidationException::withMessages(['ingredient' => 'Bahan yang sudah digunakan tidak dapat dihapus.']);
        }

        $ingredient->delete();
    }

    private function isReferenced(Ingredient $ingredient): bool
    {
        return $ingredient->purchases()->exists()
            || $ingredient->processings()->exists()
            || $ingredient->recipes()->exists();
    }

    /** @return array<string, mixed> */
    private function present(Ingredient $ingredient, bool $includeDetails = false): array
    {
        $source = $this->cost->latestSource($ingredient);

        return [
            'id' => $ingredient->id,
            'name' => $ingredient->name,
            'type' => $ingredient->type,
            'unit' => $ingredient->unit,
            'unit_cost' => $this->cost->unitCost($ingredient),
            'cost_source' => $source instanceof Purchase ? 'Pembelian' : ($source instanceof Processing ? 'Pengolahan' : null),
            'cost_source_id' => $source?->id,
            'cost_date' => $source instanceof Purchase ? $source->purchase_date->toDateString() : ($source instanceof Processing ? $source->processing_date->toDateString() : null),
            'cost_history' => $includeDetails ? $this->cost->history($ingredient) : [],
            'menu_usages' => $includeDetails
                ? $ingredient->recipes->map(fn ($recipe): array => [
                    'menu_id' => $recipe->menu_id,
                    'name' => $recipe->menu->name,
                    'quantity' => $recipe->quantity,
                    'status' => $this->menuCost->status($recipe->menu),
                ])->all() : [],
            'is_referenced' => (bool) ($ingredient->purchases_exists || $ingredient->processings_exists || $ingredient->recipes_exists),
        ];
    }
}
