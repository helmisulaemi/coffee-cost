<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuService
{
    public function __construct(private readonly MenuCostService $cost) {}

    /** @param array<string, mixed> $filters
     * @return array{items: LengthAwarePaginator, summary: array<string, int>}
     */
    public function paginate(array $filters): array
    {
        $all = $this->all();
        $summary = $this->counts($all);
        $rows = $all->filter(fn (array $row): bool => (! isset($filters['search']) || str_contains(mb_strtolower($row['name']), mb_strtolower($filters['search'])))
            && (! isset($filters['status']) || $row['status'] === $filters['status']));
        $sort = $filters['sort'] ?? 'name_asc';
        $rows = $rows->sort(function (array $a, array $b) use ($sort): int {
            if (str_starts_with($sort, 'margin_') && ($a['margin_percent'] === null || $b['margin_percent'] === null)) {
                return ($a['margin_percent'] === null ? 1 : 0) <=> ($b['margin_percent'] === null ? 1 : 0)
                    ?: $a['id'] <=> $b['id'];
            }
            $comparison = match ($sort) {
                'name_desc' => strcasecmp($b['name'], $a['name']),
                'margin_desc' => bccomp($b['margin_percent'], $a['margin_percent'], 16),
                'margin_asc' => bccomp($a['margin_percent'], $b['margin_percent'], 16),
                default => strcasecmp($a['name'], $b['name']),
            };

            return $comparison ?: $a['id'] <=> $b['id'];
        })->values();
        $page = (int) ($filters['page'] ?? 1);

        return [
            'items' => new LengthAwarePaginator($rows->forPage($page, 10)->values(), $rows->count(), 10, $page),
            'summary' => $summary,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function summaries(): array
    {
        return $this->all()->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function options(): array
    {
        return Ingredient::query()->with(['purchases', 'processings'])->orderBy('name')->get()
            ->map(fn (Ingredient $ingredient): array => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'type' => $ingredient->type,
            ])->all();
    }

    /** @param array{selling_price: string, recipes: array<int, array{ingredient_id: int, quantity: string}>} $values
     * @return array<string, mixed>
     */
    public function preview(array $values): array
    {
        $ingredients = Ingredient::query()->with(['purchases', 'processings'])
            ->whereIn('id', array_column($values['recipes'], 'ingredient_id'))->get()->keyBy('id');
        $recipes = [];
        foreach ($values['recipes'] as $index => $row) {
            $ingredient = $ingredients->get($row['ingredient_id']);
            if (! $ingredient) {
                throw ValidationException::withMessages(["recipes.$index.ingredient_id" => 'Bahan tidak ditemukan.']);
            }
            $recipes[] = ['ingredient' => $ingredient, 'quantity' => $row['quantity']];
        }

        return $this->cost->calculate($values['selling_price'], $recipes);
    }

    /** @param array{name: string, selling_price: string, recipes: array<int, array{ingredient_id: int, quantity: string}>} $values
     * @return array<string, mixed>
     */
    public function create(array $values): array
    {
        return DB::transaction(function () use ($values): array {
            $menu = Menu::query()->create(['name' => trim($values['name']), 'selling_price' => $values['selling_price']]);
            $this->replaceRecipes($menu, $values['recipes']);

            return $this->detail($menu);
        });
    }

    /** @param array{name: string, selling_price: string, recipes: array<int, array{ingredient_id: int, quantity: string}>} $values
     * @return array<string, mixed>
     */
    public function update(Menu $menu, array $values): array
    {
        return DB::transaction(function () use ($menu, $values): array {
            $menu->update(['name' => trim($values['name']), 'selling_price' => $values['selling_price']]);
            $this->replaceRecipes($menu, $values['recipes']);

            return $this->detail($menu);
        });
    }

    /** @return array<string, mixed> */
    public function detail(Menu $menu): array
    {
        $menu->load(['recipes.ingredient.purchases', 'recipes.ingredient.processings']);

        return $this->present($menu);
    }

    /** @param array<int, array{ingredient_id: int, quantity: string}> $recipes */
    private function replaceRecipes(Menu $menu, array $recipes): void
    {
        $menu->recipes()->delete();
        foreach ($recipes as $row) {
            Recipe::query()->create(['menu_id' => $menu->id] + $row);
        }
    }

    /** @return Collection<int, array<string, mixed>> */
    private function all(): Collection
    {
        return Menu::query()->with(['recipes.ingredient.purchases', 'recipes.ingredient.processings'])->get()
            ->map(fn (Menu $menu): array => $this->present($menu));
    }

    /** @return array<string, mixed> */
    private function present(Menu $menu): array
    {
        return ['id' => $menu->id, 'name' => $menu->name] + $this->cost->summary($menu);
    }

    /** @param Collection<int, array<string, mixed>> $rows
     * @return array<string, int>
     */
    private function counts(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'profit' => $rows->where('status', 'PROFIT')->count(),
            'loss' => $rows->where('status', 'LOSS')->count(),
            'break_even' => $rows->where('status', 'BREAK_EVEN')->count(),
            'incomplete' => $rows->where('status', 'INCOMPLETE')->count(),
        ];
    }
}
