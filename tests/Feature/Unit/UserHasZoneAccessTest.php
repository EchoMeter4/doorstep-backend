<?php

namespace Tests\Feature\Unit;

use Tests\TestCase;
use App\Http\Controllers\ZoneAccessController;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AccessCheckStub extends ZoneAccessController
{
    public function checkAccess($user, int $zoneId): bool
    {
        return $this->userHasZoneAccess($user, $zoneId);
    }
}

class UserHasZoneAccessTest extends TestCase
{
    use RefreshDatabase;

    private AccessCheckStub $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new AccessCheckStub();
    }

    private function createSetup(bool $roleEnabled = true): array
    {
        $org  = Organization::create(['name' => 'Org']);
        $zone = Zone::create(['organization_id' => $org->id, 'name' => 'Zone', 'type' => 'pedestrian']);
        $user = User::factory()->create();
        $role = Role::create([
            'organization_id' => $org->id,
            'name'            => 'Staff',
            'enabled'         => $roleEnabled,
        ]);
        $role->zones()->attach($zone->id);
        $user->roles()->attach($role->id);

        return [$user->load('roles.zones'), $zone];
    }

    public function test_returns_true_when_user_role_includes_zone(): void
    {
        [$user, $zone] = $this->createSetup(roleEnabled: true);

        $this->assertTrue($this->controller->checkAccess($user, $zone->id));
    }

    public function test_returns_false_when_user_has_no_role_for_zone(): void
    {
        $org       = Organization::create(['name' => 'Org']);
        $zone      = Zone::create(['organization_id' => $org->id, 'name' => 'Zone', 'type' => 'pedestrian']);
        $otherZone = Zone::create(['organization_id' => $org->id, 'name' => 'Other', 'type' => 'pedestrian']);
        $user      = User::factory()->create();
        $role      = Role::create(['organization_id' => $org->id, 'name' => 'Staff', 'enabled' => true]);
        $role->zones()->attach($otherZone->id);
        $user->roles()->attach($role->id);

        $this->assertFalse($this->controller->checkAccess($user->load('roles.zones'), $zone->id));
    }

    public function test_disabled_role_does_not_grant_access(): void
    {
        [$user, $zone] = $this->createSetup(roleEnabled: false);

        $this->assertFalse($this->controller->checkAccess($user, $zone->id));
    }
}
