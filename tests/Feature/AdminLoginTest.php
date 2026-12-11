<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_email_and_password_authenticates_the_admin(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.test']);

        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.email', 'admin@example.test')
            ->assertJsonMissingPath('user.password');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_returns_401_when_the_password_is_wrong(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);

        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong'])
            ->assertUnauthorized();

        $this->assertGuest();
    }

    public function test_returns_422_when_the_email_is_missing(): void
    {
        $this->postJson('/api/admin/login', ['password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_returns_429_after_five_failed_attempts_for_the_same_email(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/admin/login', ['email' => 'admin@example.test', 'password' => 'password'])
            ->assertTooManyRequests();

        $this->assertGuest();
    }
}
