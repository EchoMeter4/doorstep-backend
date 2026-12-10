<?php

namespace Tests\Feature\Integration;

use Tests\TestCase;
use App\Models\AccessLog;
use App\Models\Credential;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class PedestrianAccessFlowTest extends TestCase
{
    use RefreshDatabase;

    private const CODE = '100124001';

    private User $user;
    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();

        $org        = Organization::create(['name' => 'HQ']);
        $this->zone = Zone::create(['organization_id' => $org->id, 'name' => 'Lobby', 'type' => 'pedestrian']);
        $this->user = User::factory()->create(['enabled' => true]);

        $role = Role::create(['organization_id' => $org->id, 'name' => 'Staff', 'enabled' => true]);
        $role->zones()->attach($this->zone->id);
        $this->user->roles()->attach($role->id);

        Credential::create([
            'user_id'         => $this->user->id,
            'credential_code' => self::CODE,
            'is_active'       => true,
            'issued_at'       => now(),
        ]);
    }

    private function fakeAzure(string $code = self::CODE): void
    {
        Http::fake([
            '*computervision*' => Http::response([
                'readResult' => [
                    'blocks' => [[
                        'lines' => [['words' => [['text' => $code]]]],
                    ]],
                ],
            ], 200),
        ]);
    }

    public function test_valid_credential_grants_access_and_creates_log(): void
    {
        $this->fakeAzure();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => $this->zone->id,
                'image'   => UploadedFile::fake()->image('badge.png'),
            ])
            ->assertOk();

        $this->assertTrue($response->json('authorized'));
        $this->assertEquals(1, AccessLog::count());
        $this->assertEquals(self::CODE, AccessLog::first()->credential_value);
    }

    public function test_inactive_credential_denies_access_and_logs_denial(): void
    {
        Credential::where('user_id', $this->user->id)->update(['is_active' => false]);
        $this->fakeAzure();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => $this->zone->id,
                'image'   => UploadedFile::fake()->image('badge.png'),
            ])
            ->assertOk();

        $this->assertFalse($response->json('authorized'));
        $this->assertFalse(AccessLog::first()->is_authorized);
    }

    public function test_credential_without_zone_role_denies_access(): void
    {
        $org       = Organization::create(['name' => 'Other Org']);
        $otherZone = Zone::create(['organization_id' => $org->id, 'name' => 'Restricted', 'type' => 'pedestrian']);
        $this->fakeAzure();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => $otherZone->id,
                'image'   => UploadedFile::fake()->image('badge.png'),
            ])
            ->assertOk();

        $this->assertFalse($response->json('authorized'));
    }
}
