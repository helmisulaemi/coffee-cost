<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['email' => 'dimas@example.test', 'password' => 'secret123']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('user.email', $user->email)->assertJsonStructure(['token']);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $token = User::factory()->create()->createToken('browser')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk()
            ->assertJsonPath('message', 'Berhasil keluar.');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_forgot_password_has_same_response_for_known_and_unknown_email(): void
    {
        $user = User::factory()->create();
        $known = $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk()->json('message');
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'unknown@example.test'])->assertOk()->json('message');
        $this->assertSame($known, $unknown);
    }

    public function test_reset_password_updates_password_and_invalidates_existing_tokens(): void
    {
        $user = User::factory()->create(['password' => 'old-secret']);
        $user->createToken('browser');
        $resetToken = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));
        $this->assertCount(0, $user->tokens);
    }
}
