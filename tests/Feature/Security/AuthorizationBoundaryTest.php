<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class AuthorizationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_logs_cannot_be_deleted_via_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/logs/1')
            ->assertStatus(404);
    }

    public function test_access_attempt_for_nonexistent_zone_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => 99999,
                'image'   => UploadedFile::fake()->image('badge.png'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['zone_id']);
    }

    public function test_register_requires_strong_password(): void
    {
        $this->postJson('/api/register', [
            'name'     => 'John',
            'email'    => 'john@example.com',
            'password' => 'abc',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
