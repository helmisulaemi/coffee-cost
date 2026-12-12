<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessingService
{
    public function __construct(private readonly IngredientService $ingredients) {}

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $paginator = Processing::query()->with('purchase.ingredient', 'outputIngredient')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('purchase.ingredient', fn (Builder $ingredient) => $ingredient->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('outputIngredient', fn (Builder $ingredient) => $ingredient->where('name', 'like', '%'.$search.'%'));
            }))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('processing_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('processing_date', '<=', $date))
            ->orderByDesc('processing_date')->orderByDesc('created_at')->orderByDesc('id')->paginate(10);
        $latestIds = Processing::query()->whereIn('output_ingredient_id', $paginator->getCollection()->pluck('output_ingredient_id'))
            ->orderByDesc('processing_date')->orderByDesc('created_at')->orderByDesc('id')
            ->get(['id', 'output_ingredient_id'])->unique('output_ingredient_id')->pluck('id', 'output_ingredient_id');

        return $paginator->through(fn (Processing $processing): array => $this->present($processing, $latestIds->get($processing->output_ingredient_id) === $processing->id));
    }

    /** @return array<string, mixed> */
    public function formOptions(): array
    {
        return [
            'purchases' => Purchase::query()->with('ingredient')->whereHas('ingredient', fn (Builder $query) => $query->where('type', 'raw')->where('unit', 'gram'))
                ->orderByDesc('purchase_date')->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Purchase $purchase): array => [
                    'id' => $purchase->id,
                    'date' => $purchase->purchase_date->toDateString(),
                    'quantity' => $purchase->quantity,
                    'unit_cost' => bcdiv($purchase->total_price, $purchase->quantity, 16),
                    'ingredient' => ['id' => $purchase->ingredient->id, 'name' => $purchase->ingredient->name],
                ])->all(),
            'output_ingredients' => Ingredient::query()->where('type', 'processed')->where('unit', 'gram')->orderBy('name')->get(['id', 'name'])->toArray(),
        ];
    }

    /** @param array{purchase_id: int, output_ingredient_id: int, input_quantity: string, output_quantity: string, processing_date: string}
     * @return array<string, mixed>
     */
    public function preview(array $values): array
    {
        $purchase = Purchase::query()->with('ingredient')->findOrFail($values['purchase_id']);
        $output = Ingredient::query()->findOrFail($values['output_ingredient_id']);
        if ($purchase->ingredient->type !== 'raw' || $purchase->ingredient->unit !== 'gram') {
            throw ValidationException::withMessages(['purchase_id' => 'Sumber harus pembelian bahan baku dalam gram.']);
        }
        if ($output->type !== 'processed' || $output->unit !== 'gram') {
            throw ValidationException::withMessages(['output_ingredient_id' => 'Hasil harus bahan olahan dalam gram.']);
        }
        if (bccomp($values['input_quantity'], $purchase->quantity, 4) === 1) {
            throw ValidationException::withMessages(['input_quantity' => 'Berat awal tidak boleh melebihi jumlah pembelian.']);
        }
        if (bccomp($values['output_quantity'], $values['input_quantity'], 4) === 1) {
            throw ValidationException::withMessages(['output_quantity' => 'Berat hasil tidak boleh melebihi berat awal.']);
        }

        $totalCost = bcdiv(bcmul($values['input_quantity'], $purchase->total_price, 12), $purchase->quantity, 8);
        $loss = bcsub($values['input_quantity'], $values['output_quantity'], 4);

        return [
            'source' => ['id' => $purchase->ingredient->id, 'name' => $purchase->ingredient->name],
            'output' => ['id' => $output->id, 'name' => $output->name],
            'source_unit_cost' => bcdiv($purchase->total_price, $purchase->quantity, 16),
            'total_cost' => $totalCost,
            'output_unit_cost' => bcdiv($totalCost, $values['output_quantity'], 16),
            'loss_quantity' => $loss,
            'loss_percent' => bcdiv(bcmul($loss, '100', 8), $values['input_quantity'], 4),
            'yield_percent' => bcdiv(bcmul($values['output_quantity'], '100', 8), $values['input_quantity'], 4),
        ];
    }

    /** @param array{purchase_id: int, output_ingredient_id: int, input_quantity: string, output_quantity: string, processing_date: string}
     * @return array<string, mixed>
     */
    public function create(array $values): array
    {
        $preview = $this->preview($values);
        $processing = Processing::query()->create($values + ['total_cost' => $preview['total_cost']]);

        return $this->detail($processing);
    }

    /** @return array<string, mixed> */
    public function detail(Processing $processing): array
    {
        $processing->load('purchase.ingredient', 'outputIngredient');
        $latest = $processing->outputIngredient->processings()->first();
        $data = $this->present($processing, $latest?->id === $processing->id);
        $ingredient = $this->ingredients->detail($processing->outputIngredient);
        $data['menu_usages'] = collect($ingredient['menu_usages'])->map(fn (array $usage): array => $usage + [
            'cost' => $ingredient['unit_cost'] !== null ? bcmul($usage['quantity'], $ingredient['unit_cost'], 16) : null,
        ])->all();
        $data['deletion'] = $this->deletionStatus($processing);

        return $data;
    }

    /** @return array{allowed: bool, reason: ?string, message: string} */
    public function deletionStatus(Processing $processing): array
    {
        $latest = $processing->outputIngredient->processings()->first();
        if ($latest?->id === $processing->id) {
            $menus = $processing->outputIngredient->recipes()->with('menu:id,name')->get()
                ->pluck('menu.name')->filter()->unique()->values()->all();
            if ($menus !== []) {
                return [
                    'allowed' => false,
                    'reason' => 'active_recipe_source',
                    'message' => 'Pengolahan ini menjadi sumber biaya terkini untuk menu '.implode(', ', $menus).'. Catat pengolahan pengganti terlebih dahulu.',
                ];
            }
        }

        return ['allowed' => true, 'reason' => null, 'message' => 'Pengolahan ini dapat dihapus. Tindakan ini tidak dapat dibatalkan.'];
    }

    public function delete(Processing $processing): void
    {
        DB::transaction(function () use ($processing): void {
            $locked = Processing::query()->lockForUpdate()->findOrFail($processing->id);
            Ingredient::query()->whereKey($locked->output_ingredient_id)->lockForUpdate()->firstOrFail();
            $status = $this->deletionStatus($locked);
            if (! $status['allowed']) {
                throw new DomainException($status['message']);
            }

            $locked->delete();
        });
    }

    /** @return array<string, mixed> */
    private function present(Processing $processing, bool $isLatest): array
    {
        $loss = bcsub($processing->input_quantity, $processing->output_quantity, 4);

        return [
            'id' => $processing->id,
            'processing_date' => $processing->processing_date->toDateString(),
            'input_quantity' => $processing->input_quantity,
            'output_quantity' => $processing->output_quantity,
            'total_cost' => $processing->total_cost,
            'output_unit_cost' => bcdiv($processing->total_cost, $processing->output_quantity, 16),
            'source_unit_cost' => bcdiv($processing->purchase->total_price, $processing->purchase->quantity, 16),
            'loss_quantity' => $loss,
            'loss_percent' => bcdiv(bcmul($loss, '100', 8), $processing->input_quantity, 4),
            'yield_percent' => bcdiv(bcmul($processing->output_quantity, '100', 8), $processing->input_quantity, 4),
            'is_latest' => $isLatest,
            'purchase' => [
                'id' => $processing->purchase->id,
                'date' => $processing->purchase->purchase_date->toDateString(),
                'quantity' => $processing->purchase->quantity,
                'total_price' => $processing->purchase->total_price,
                'ingredient' => [
                    'id' => $processing->purchase->ingredient->id,
                    'name' => $processing->purchase->ingredient->name,
                ],
            ],
            'output_ingredient' => [
                'id' => $processing->outputIngredient->id,
                'name' => $processing->outputIngredient->name,
            ],
        ];
    }
}
