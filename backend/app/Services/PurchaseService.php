<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Purchase;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private readonly IngredientService $ingredients) {}

    /** @param array<string, mixed> $filters
     * @return array{items: LengthAwarePaginator, total_spend: string}
     */
    public function paginate(array $filters): array
    {
        $query = Purchase::query()->with('ingredient')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas('ingredient', fn (Builder $ingredient) => $ingredient->where('name', 'like', '%'.$search.'%')))
            ->when($filters['ingredient_id'] ?? null, fn (Builder $query, int $id) => $query->where('ingredient_id', $id))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('purchase_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('purchase_date', '<=', $date));

        $totalSpend = (string) (clone $query)->sum('total_price');
        $direction = ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';
        $paginator = $query->orderBy('purchase_date', $direction)->orderBy('created_at')
            ->orderBy('id')->paginate(10);
        $latestIds = Purchase::query()->whereIn('ingredient_id', $paginator->getCollection()->pluck('ingredient_id'))
            ->orderByDesc('purchase_date')->orderByDesc('created_at')->orderByDesc('id')
            ->get(['id', 'ingredient_id'])->unique('ingredient_id')->pluck('id', 'ingredient_id');

        return [
            'items' => $paginator->through(fn (Purchase $purchase): array => $this->present($purchase, $latestIds->get($purchase->ingredient_id) === $purchase->id)),
            'total_spend' => $totalSpend,
        ];
    }

    /** @return array<string, mixed> */
    public function formOptions(): array
    {
        return Ingredient::query()->where('type', 'raw')->orderBy('name')->get(['id', 'name', 'unit'])->toArray();
    }

    /** @param array{ingredient_id: int, purchase_date: string, quantity: string, total_price: string}
     * @return array<string, mixed>
     */
    public function preview(array $values): array
    {
        $ingredient = Ingredient::query()->findOrFail($values['ingredient_id']);
        if ($ingredient->type !== 'raw') {
            throw ValidationException::withMessages(['ingredient_id' => 'Pembelian hanya untuk bahan baku.']);
        }

        $current = $ingredient->purchases()->first();
        $oldCost = $current ? bcdiv($current->total_price, $current->quantity, 16) : null;
        $newCost = bcdiv($values['total_price'], $values['quantity'], 16);
        $willBeLatest = ! $current || $values['purchase_date'] >= $current->purchase_date->toDateString();
        $difference = $oldCost !== null ? bcsub($newCost, $oldCost, 16) : null;

        return [
            'ingredient' => ['id' => $ingredient->id, 'name' => $ingredient->name, 'unit' => $ingredient->unit],
            'previous_cost' => $oldCost,
            'previous_date' => $current?->purchase_date->toDateString(),
            'new_cost' => $newCost,
            'current_cost_after_save' => $willBeLatest ? $newCost : $oldCost,
            'difference' => $difference,
            'difference_percent' => $oldCost !== null && bccomp($oldCost, '0', 16) !== 0
                ? bcdiv(bcmul($difference, '100', 16), $oldCost, 4) : null,
            'will_be_latest' => $willBeLatest,
        ];
    }

    /** @param array{ingredient_id: int, purchase_date: string, quantity: string, total_price: string}
     * @return array<string, mixed>
     */
    public function create(array $values): array
    {
        $this->preview($values);
        $purchase = Purchase::query()->create($values);

        return $this->detail($purchase);
    }

    /** @return array<string, mixed> */
    public function detail(Purchase $purchase): array
    {
        $purchase->load('ingredient');
        $history = $purchase->ingredient->purchases()->get();
        $latest = $history->first();
        $index = $history->search(fn (Purchase $source) => $source->id === $purchase->id);
        $previous = $index !== false ? $history->get($index + 1) : null;
        $data = $this->present($purchase, $latest?->id === $purchase->id);
        $data['previous_source'] = $previous ? [
            'id' => $previous->id,
            'date' => $previous->purchase_date->toDateString(),
            'unit_cost' => bcdiv($previous->total_price, $previous->quantity, 16),
        ] : null;
        $difference = $previous ? bcsub($data['unit_cost'], $data['previous_source']['unit_cost'], 16) : null;
        $data['difference'] = $difference;
        $data['difference_percent'] = $difference !== null && bccomp($data['previous_source']['unit_cost'], '0', 16) !== 0
            ? bcdiv(bcmul($difference, '100', 16), $data['previous_source']['unit_cost'], 4) : null;
        $ingredient = $this->ingredients->detail($purchase->ingredient);
        $data['menu_usages'] = collect($ingredient['menu_usages'])->map(fn (array $usage): array => $usage + [
            'cost' => $ingredient['unit_cost'] !== null ? bcmul($usage['quantity'], $ingredient['unit_cost'], 16) : null,
        ])->all();
        $data['deletion'] = $this->deletionStatus($purchase);

        return $data;
    }

    /** @return array{allowed: bool, reason: ?string, message: string} */
    public function deletionStatus(Purchase $purchase): array
    {
        if ($purchase->processings()->exists()) {
            return [
                'allowed' => false,
                'reason' => 'used_in_processing',
                'message' => 'Pembelian ini menjadi sumber pengolahan bahan. Hapus pengolahan terkait terlebih dahulu.',
            ];
        }

        $latest = $purchase->ingredient->purchases()->first();
        if ($latest?->id === $purchase->id) {
            $menus = $purchase->ingredient->recipes()->with('menu:id,name')->get()
                ->pluck('menu.name')->filter()->unique()->values()->all();
            if ($menus !== []) {
                return [
                    'allowed' => false,
                    'reason' => 'active_recipe_source',
                    'message' => 'Pembelian ini menjadi sumber biaya terkini untuk menu '.implode(', ', $menus).'. Catat pembelian pengganti terlebih dahulu.',
                ];
            }
        }

        return ['allowed' => true, 'reason' => null, 'message' => 'Pembelian ini dapat dihapus. Tindakan ini tidak dapat dibatalkan.'];
    }

    public function delete(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase): void {
            $locked = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            Ingredient::query()->whereKey($locked->ingredient_id)->lockForUpdate()->firstOrFail();
            $status = $this->deletionStatus($locked);
            if (! $status['allowed']) {
                throw new DomainException($status['message']);
            }

            $locked->delete();
        });
    }

    /** @return array<string, mixed> */
    private function present(Purchase $purchase, bool $isLatest): array
    {
        return [
            'id' => $purchase->id,
            'purchase_date' => $purchase->purchase_date->toDateString(),
            'quantity' => $purchase->quantity,
            'total_price' => $purchase->total_price,
            'unit_cost' => bcdiv($purchase->total_price, $purchase->quantity, 16),
            'is_latest' => $isLatest,
            'ingredient' => [
                'id' => $purchase->ingredient->id,
                'name' => $purchase->ingredient->name,
                'unit' => $purchase->ingredient->unit,
            ],
        ];
    }
}
