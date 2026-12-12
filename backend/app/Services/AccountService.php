<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AccountService
{
    /** @return array<string, int|string|null> */
    public function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'shop_name' => $user->shop_name,
            'theme_preference' => $user->theme_preference,
        ];
    }

    /** @param array{name: string, email: string, shop_name?: ?string, theme_preference: string}
     * @return array<string, int|string|null>
     */
    public function updateProfile(User $user, array $values): array
    {
        $user->update([
            'name' => trim($values['name']),
            'email' => $values['email'],
            'shop_name' => isset($values['shop_name']) ? trim($values['shop_name']) : null,
            'theme_preference' => $values['theme_preference'],
        ]);

        return $this->profile($user->refresh());
    }

    /** @param array{current_password: string, password: string, password_confirmation: string} $values */
    public function updatePassword(User $user, array $values): void
    {
        if (! Hash::check($values['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }
        $user->update(['password' => $values['password']]);
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->id)->delete();
        }
    }
}
