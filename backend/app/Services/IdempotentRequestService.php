<?php

namespace App\Services;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IdempotentRequestService
{
    public function execute(Request $request, Closure $operation): JsonResponse
    {
        $requestId = $request->header('Idempotency-Key');
        if ($requestId === null) {
            return $operation();
        }
        if (! is_string($requestId) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $requestId)) {
            return response()->json(['message' => 'Idempotency-Key harus berupa UUID.'], 422);
        }

        $payload = $request->all();
        ksort($payload);
        $hash = hash('sha256', $request->method().'|'.$request->path().'|'.json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($request, $requestId, $hash, $operation): JsonResponse {
            $userId = $request->user()->id;
            $inserted = DB::table('idempotency_requests')->insertOrIgnore([
                'user_id' => $userId,
                'request_id' => $requestId,
                'payload_hash' => $hash,
                'created_at' => now(),
            ]);
            $record = DB::table('idempotency_requests')
                ->where('user_id', $userId)->where('request_id', $requestId)->lockForUpdate()->first();

            if (! $inserted) {
                if ($record->payload_hash !== $hash) {
                    return response()->json(['message' => 'ID permintaan sudah dipakai untuk aksi berbeda.'], 409);
                }
                if ($record->status_code === null) {
                    return response()->json(['message' => 'Permintaan masih diproses.'], 202);
                }

                return response()->json(json_decode($record->response, true), $record->status_code);
            }

            $response = $operation();
            DB::table('idempotency_requests')->where('id', $record->id)->update([
                'response' => json_encode($response->getData(true), JSON_THROW_ON_ERROR),
                'status_code' => $response->status(),
            ]);

            return $response;
        }, 3);
    }

    public function status(Request $request, string $requestId): JsonResponse
    {
        $record = DB::table('idempotency_requests')->where('user_id', $request->user()->id)
            ->where('request_id', $requestId)->first();
        if (! $record || $record->status_code === null) {
            return response()->json(['state' => 'unknown'], 202);
        }

        return response()->json([
            'state' => 'confirmed',
            'status_code' => $record->status_code,
            'response' => json_decode($record->response, true),
        ]);
    }
}
