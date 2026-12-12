<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProcessingResource;
use App\Models\Processing;
use App\Services\IdempotentRequestService;
use App\Services\ProcessingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ProcessingController extends Controller
{
    public function __construct(
        private readonly ProcessingService $processings,
        private readonly IdempotentRequestService $idempotency,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return ProcessingResource::collection($this->processings->paginate($filters));
    }

    public function options(): JsonResponse
    {
        return response()->json(['data' => $this->processings->formOptions()]);
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->processings->preview($this->values($request))]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            return (new ProcessingResource($this->processings->create($this->values($request))))->response()->setStatusCode(201);
        });
    }

    public function show(Processing $processing): ProcessingResource
    {
        return new ProcessingResource($this->processings->detail($processing));
    }

    public function destroy(Processing $processing): JsonResponse
    {
        try {
            $this->processings->delete($processing);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'code' => 'DELETE_BLOCKED'], 409);
        }

        return response()->json(null, 204);
    }

    /** @return array{purchase_id: int, output_ingredient_id: int, input_quantity: string, output_quantity: string, processing_date: string} */
    private function values(Request $request): array
    {
        $values = $request->validate([
            'purchase_id' => ['required', 'integer', Rule::exists('purchases', 'id')],
            'output_ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')],
            'input_quantity' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
            'output_quantity' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
            'processing_date' => ['required', 'date_format:Y-m-d'],
        ]);

        return [
            'purchase_id' => (int) $values['purchase_id'],
            'output_ingredient_id' => (int) $values['output_ingredient_id'],
            'input_quantity' => (string) $values['input_quantity'],
            'output_quantity' => (string) $values['output_quantity'],
            'processing_date' => $values['processing_date'],
        ];
    }
}
