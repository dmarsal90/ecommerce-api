<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_locks_one_account_after_five_wrong_passwords(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
        }
        // The same account in other letter case is still the same bucket.
        $this->postJson('/api/login', ['email' => strtoupper($user->email), 'password' => 'wrong'])->assertStatus(422);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
        // Even the right password waits, so a guess that lands after the lock does not log in.
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);

        $this->postJson('/api/login', ['email' => $other->email, 'password' => 'wrong'])->assertStatus(422);
    }

    public function test_a_non_string_email_is_a_validation_error_not_a_server_error(): void
    {
        $this->postJson('/api/login', ['email' => ['a@b.test'], 'password' => 'x'])->assertStatus(422);
    }

    public function test_forgot_password_is_limited_per_account(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/forgot-password', ['email' => 'someone@example.test'])->assertOk();
        }

        $this->postJson('/api/forgot-password', ['email' => 'someone@example.test'])->assertStatus(429);
        $this->postJson('/api/forgot-password', ['email' => 'another@example.test'])->assertOk();
    }
}
