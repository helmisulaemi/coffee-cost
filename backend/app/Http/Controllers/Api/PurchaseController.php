<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PurchaseResource;
use App\Models\Purchase;
use App\Services\IdempotentRequestService;
use App\Services\PurchaseService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseService $purchases,
        private readonly IdempotentRequestService $idempotency,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'ingredient_id' => ['nullable', 'integer', Rule::exists('ingredients', 'id')],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'in:newest,oldest'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $result = $this->purchases->paginate($filters);

        return PurchaseResource::collection($result['items'])->additional(['summary' => ['total_spend' => $result['total_spend']]]);
    }

    public function options(): JsonResponse
    {
        return response()->json(['data' => $this->purchases->formOptions()]);
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->purchases->preview($this->values($request))]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            return (new PurchaseResource($this->purchases->create($this->values($request))))->response()->setStatusCode(201);
        });
    }

    public function show(Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->purchases->detail($purchase));
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        try {
            $this->purchases->delete($purchase);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'code' => 'DELETE_BLOCKED'], 409);
        }

        return response()->json(null, 204);
    }

    /** @return array{ingredient_id: int, purchase_date: string, quantity: string, total_price: string} */
    private function values(Request $request): array
    {
        $values = $request->validate([
            'ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')],
            'purchase_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'quantity' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
            'total_price' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
        ]);

        return [
            'ingredient_id' => (int) $values['ingredient_id'],
            'purchase_date' => $values['purchase_date'],
            'quantity' => (string) $values['quantity'],
            'total_price' => (string) $values['total_price'],
        ];
    }
}
