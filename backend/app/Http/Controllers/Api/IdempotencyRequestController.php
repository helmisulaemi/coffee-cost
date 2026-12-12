<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IdempotentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IdempotencyRequestController extends Controller
{
    public function __construct(private readonly IdempotentRequestService $idempotency) {}

    public function show(Request $request, string $requestId): JsonResponse
    {
        return $this->idempotency->status($request, $requestId);
    }
}
