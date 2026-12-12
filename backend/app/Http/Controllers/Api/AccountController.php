<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\IdempotentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly IdempotentRequestService $idempotency,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->accounts->profile($request->user()));
    }

    public function updateProfile(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            $values = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user())],
                'shop_name' => ['nullable', 'string', 'max:255'],
                'theme_preference' => ['required', 'in:light,dark,system'],
            ]);

            return response()->json($this->accounts->updateProfile($request->user(), $values));
        });
    }

    public function updatePassword(Request $request): JsonResponse
    {
        return $this->idempotency->execute($request, function () use ($request): JsonResponse {
            $values = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);
            $this->accounts->updatePassword($request->user(), $values);

            return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
        });
    }
}
