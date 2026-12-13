<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Processing;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function __construct(private readonly MenuService $menus) {}

    /** @return array<string, mixed> */
    public function overview(): array
    {
        $menus = $this->menus->summaries();
        $counts = [
            'profit' => count(array_filter($menus, fn (array $menu): bool => $menu['status'] === 'PROFIT')),
            'loss' => count(array_filter($menus, fn (array $menu): bool => $menu['status'] === 'LOSS')),
            'break_even' => count(array_filter($menus, fn (array $menu): bool => $menu['status'] === 'BREAK_EVEN')),
            'incomplete' => count(array_filter($menus, fn (array $menu): bool => $menu['status'] === 'INCOMPLETE')),
        ];
        $margins = array_values(array_filter($menus, fn (array $menu): bool => $menu['margin_percent'] !== null));
        usort($margins, fn (array $left, array $right): int => bccomp($right['margin_percent'], $left['margin_percent'], 8));
        $attention = array_values(array_filter($menus, fn (array $menu): bool => in_array($menu['status'], ['LOSS', 'INCOMPLETE'], true)));
        usort($attention, fn (array $left, array $right): int => ($left['status'] === 'LOSS' ? 0 : 1) <=> ($right['status'] === 'LOSS' ? 0 : 1)
            ?: strcmp($left['name'], $right['name']));

        $recentDates = Purchase::query()->select('purchase_date')->distinct()
            ->orderByDesc('purchase_date')->limit(3)->pluck('purchase_date');
        $latestPurchases = Purchase::query()->with('ingredient')->whereIn('purchase_date', $recentDates)
            ->orderByDesc('purchase_date')->orderBy('created_at')->orderBy('id')->get()
            ->unique(fn (Purchase $purchase): string => $purchase->purchase_date->toDateString())->take(3)
            ->map(fn (Purchase $purchase): array => [
                'id' => $purchase->id,
                'purchase_date' => $purchase->purchase_date->toDateString(),
                'quantity' => $purchase->quantity,
                'total_price' => $purchase->total_price,
                'unit_cost' => bcdiv($purchase->total_price, $purchase->quantity, 16),
                'ingredient' => [
                    'id' => $purchase->ingredient->id,
                    'name' => $purchase->ingredient->name,
                    'unit' => $purchase->ingredient->unit,
                ],
            ])->values()->all();

        $purchaseDate = Purchase::query()->max('purchase_date');
        $processingDate = Processing::query()->max('processing_date');
        $recordedDate = max($purchaseDate ?? '', $processingDate ?? '');

        return [
            'recorded_date' => $recordedDate ? substr($recordedDate, 0, 10) : null,
            'summary' => ['ingredients' => Ingredient::query()->count(), 'menus' => count($menus)] + $counts,
            'margins' => array_map(fn (array $menu): array => [
                'id' => $menu['id'], 'name' => $menu['name'], 'margin_percent' => $menu['margin_percent'],
            ], $margins),
            'attention' => array_map(fn (array $menu): array => [
                'id' => $menu['id'], 'name' => $menu['name'], 'selling_price' => $menu['selling_price'],
                'cost' => $menu['cost'], 'profit' => $menu['profit'], 'margin_percent' => $menu['margin_percent'],
                'status' => $menu['status'], 'status_label' => $menu['status_label'],
            ], $attention),
            'latest_purchases' => $latestPurchases,
            'cost_change' => $this->latestCostChange(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function latestCostChange(): ?array
    {
        $latest = Purchase::query()->with('ingredient')
            ->whereHas('ingredient', fn (Builder $query): Builder => $query->has('purchases', '>=', 2))
            ->orderByDesc('purchase_date')->orderByDesc('created_at')->orderByDesc('id')->first();
        if (! $latest) {
            return null;
        }

        $previous = Purchase::query()->where('ingredient_id', $latest->ingredient_id)
            ->whereKeyNot($latest->id)->orderByDesc('purchase_date')->orderByDesc('created_at')->orderByDesc('id')->first();
        if (! $previous) {
            return null;
        }

        $currentCost = bcdiv($latest->total_price, $latest->quantity, 16);
        $previousCost = bcdiv($previous->total_price, $previous->quantity, 16);
        $difference = bcsub($currentCost, $previousCost, 16);

        return [
            'ingredient' => ['id' => $latest->ingredient->id, 'name' => $latest->ingredient->name, 'unit' => $latest->ingredient->unit],
            'purchase_date' => $latest->purchase_date->toDateString(),
            'previous_unit_cost' => $previousCost,
            'current_unit_cost' => $currentCost,
            'difference' => $difference,
            'difference_percent' => bccomp($previousCost, '0', 16) === 0
                ? null : bcdiv(bcmul($difference, '100', 16), $previousCost, 4),
        ];
    }
}
