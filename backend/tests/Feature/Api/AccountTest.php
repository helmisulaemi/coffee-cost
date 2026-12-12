<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_and_password_require_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->patchJson('/api/user/profile')->assertUnauthorized();
        $this->putJson('/api/user/password')->assertUnauthorized();
    }

    public function test_profile_update_and_password_verification(): void
    {
        $user = User::factory()->create(['name' => 'Mas Dimas', 'shop_name' => 'Kedai Mas Dimas']);
        $this->actingAs($user);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('shop_name', 'Kedai Mas Dimas');
        $this->patchJson('/api/user/profile', [
            'name' => 'Dimas', 'email' => 'dimas@example.test', 'shop_name' => 'Kedai Baru', 'theme_preference' => 'dark',
        ])->assertOk()->assertJsonPath('theme_preference', 'dark');
        $this->putJson('/api/user/password', [
            'current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/user/password', [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertOk();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
