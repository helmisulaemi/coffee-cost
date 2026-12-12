<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\IdempotentRequestService;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menus,
        private readonly IdempotentRequestService $idempotency,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:PROFIT,LOSS,BREAK_EVEN,INCOMPLETE'],
            'sort' => ['nullable', 'in:name_asc,name_desc,margin_asc,margin_desc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = $this->menus->paginate($filters);

        return MenuResource::collection($result['items'])->additional(['summary' => $result['summary']]);
    }

    public function options(): JsonResponse
    {
        return response()->json(['data' => $this->menus->options()]);
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->menus->preview($this->values($request, false))]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            return (new MenuResource($this->menus->create($this->values($request))))->response()->setStatusCode(201);
        });
    }

    public function show(Menu $menu): MenuResource
    {
        return new MenuResource($this->menus->detail($menu));
    }

    public function update(Request $request, Menu $menu): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request, $menu): JsonResponse {
            return (new MenuResource($this->menus->update($menu, $this->values($request))))->response();
        });
    }

    /** @return array<string, mixed> */
    private function values(Request $request, bool $withName = true): array
    {
        $rules = [
            'selling_price' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'recipes' => ['required', 'array', 'min:1'],
            'recipes.*.ingredient_id' => ['required', 'integer', 'distinct', Rule::exists('ingredients', 'id')],
            'recipes.*.quantity' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
        ];
        if ($withName) {
            $rules['name'] = ['required', 'string', 'max:255'];
        }
        $values = $request->validate($rules);
        $values['selling_price'] = (string) $values['selling_price'];
        if ($withName) {
            $values['name'] = trim($values['name']);
        }
        $values['recipes'] = array_map(fn (array $row): array => [
            'ingredient_id' => (int) $row['ingredient_id'],
            'quantity' => (string) $row['quantity'],
        ], $values['recipes']);

        return $values;
    }
}
