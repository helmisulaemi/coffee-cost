<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IngredientResource;
use App\Models\Ingredient;
use App\Services\IdempotentRequestService;
use App\Services\IngredientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class IngredientController extends Controller
{
    public function __construct(
        private readonly IngredientService $ingredients,
        private readonly IdempotentRequestService $idempotency,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:raw,processed'],
            'unit' => ['nullable', 'in:gram,ml,pcs'],
            'cost' => ['nullable', 'in:available,missing'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return IngredientResource::collection($this->ingredients->paginate($filters));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            $values = $request->validate([
                'name' => ['required', 'string', 'max:100', Rule::unique('ingredients', 'name')],
                'type' => ['required', 'in:raw,processed'],
                'unit' => ['required', 'in:gram,ml,pcs'],
            ]);

            return (new IngredientResource($this->ingredients->create($values)))->response()->setStatusCode(201);
        });
    }

    public function show(Ingredient $ingredient): IngredientResource
    {
        return new IngredientResource($this->ingredients->detail($ingredient));
    }

    public function update(Request $request, Ingredient $ingredient): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request, $ingredient): JsonResponse {
            $values = $request->validate([
                'name' => ['required', 'string', 'max:100', Rule::unique('ingredients', 'name')->ignore($ingredient)],
                'type' => ['required', 'in:raw,processed'],
                'unit' => ['required', 'in:gram,ml,pcs'],
            ]);

            return (new IngredientResource($this->ingredients->update($ingredient, $values)))->response();
        });
    }

    public function destroy(Request $request, int $ingredient): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($ingredient): JsonResponse {
            $this->ingredients->delete($ingredient);

            return response()->json(status: 204);
        });
    }
}
