<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class InputValidationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_sql_injection_string_in_zone_id_is_rejected(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => '1 OR 1=1',
                'image'   => UploadedFile::fake()->image('badge.png'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['zone_id']);
    }

    public function test_oversized_image_is_rejected(): void
    {
        $largeImage = UploadedFile::fake()->image('large.png', 100, 100)->size(10241);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => 1,
                'image'   => $largeImage,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_non_image_file_is_rejected(): void
    {
        $textFile = UploadedFile::fake()->create('data.txt', 10, 'text/plain');

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => 1,
                'image'   => $textFile,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }
}
