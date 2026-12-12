<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return response()->json($this->auth->login($credentials));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $values = $request->validate(['email' => ['required', 'email']]);
        $this->auth->sendResetLink($values['email']);

        return response()->json(['message' => 'Jika email terdaftar, tautan reset akan dikirim.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $values = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $this->auth->resetPassword($values);

        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }
}
