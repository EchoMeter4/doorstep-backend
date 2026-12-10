<?php

namespace Tests\Feature\Integration;

use Tests\TestCase;
use App\Models\AccessLog;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class VehicularAccessFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Zone $zone;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $org        = Organization::create(['name' => 'HQ']);
        $this->zone = Zone::create(['organization_id' => $org->id, 'name' => 'Parking', 'type' => 'vehicular']);
        $this->user = User::factory()->create(['enabled' => true]);

        $role = Role::create(['organization_id' => $org->id, 'name' => 'Staff', 'enabled' => true]);
        $role->zones()->attach($this->zone->id);
        $this->user->roles()->attach($role->id);

        $this->vehicle = Vehicle::create(['plate_number' => 'ABC-123']);
        $this->vehicle->users()->attach($this->user->id);
    }

    private function fakePlate(string $plate): void
    {
        Http::fake([
            '*plate*' => Http::response([
                'results' => [['plate' => $plate, 'score' => 0.95]],
            ], 201),
        ]);
    }

    public function test_registered_plate_with_zone_access_grants_entry(): void
    {
        $this->fakePlate('ABC-123');

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => $this->zone->id,
                'image'   => UploadedFile::fake()->image('plate.png'),
            ])
            ->assertOk();

        $this->assertTrue($response->json('authorized'));
        $this->assertEquals(1, AccessLog::count());
    }

    public function test_unregistered_plate_denies_access(): void
    {
        $this->fakePlate('XYZ-999');

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/access', [
                'zone_id' => $this->zone->id,
                'image'   => UploadedFile::fake()->image('plate.png'),
            ])
            ->assertOk();

        $this->assertFalse($response->json('authorized'));
        $this->assertFalse(AccessLog::first()->is_authorized);
    }
}
