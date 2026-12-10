<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthenticationGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_to_protected_route_returns_401(): void
    {
        $this->getJson('/api/logs?from=2025-01-01&to=2025-01-31')
            ->assertUnauthorized();
    }

    public function test_invalidated_token_cannot_access_api_after_logout(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_wrong_credentials_return_401(): void
    {
        User::factory()->create(['email' => 'user@example.com', 'password' => bcrypt('CorrectPass!1234')]);

        $this->postJson('/api/login', [
            'email'    => 'user@example.com',
            'password' => 'WrongPassword',
        ])->assertStatus(401)->assertJsonMissing(['token']);
    }
}
