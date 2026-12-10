<?php

namespace Tests\Feature\Unit;

use Tests\TestCase;
use App\Models\AccessLog;
use App\Models\Organization;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

class AccessLogModelTest extends TestCase
{
    use RefreshDatabase;

    private function createLog(array $overrides = []): AccessLog
    {
        $org  = Organization::create(['name' => 'Test Org']);
        $zone = Zone::create(['organization_id' => $org->id, 'name' => 'Gate', 'type' => 'pedestrian']);

        return AccessLog::create(array_merge([
            'log_code'         => Str::random(12),
            'zone_id'          => $zone->id,
            'action_type'      => 'zone_access',
            'is_authorized'    => 1,
            'credential_type'  => 'credential',
            'credential_value' => '100124001',
        ], $overrides));
    }

    public function test_is_authorized_cast_to_boolean(): void
    {
        $log = $this->createLog(['is_authorized' => 1]);

        $this->assertIsBool($log->is_authorized);
        $this->assertTrue($log->is_authorized);
    }

    public function test_soft_delete_excludes_log_from_default_query(): void
    {
        $log = $this->createLog();
        $log->delete();

        $this->assertEquals(0, AccessLog::count());
        $this->assertEquals(1, AccessLog::withTrashed()->count());
    }

    public function test_users_relationship_returns_all_attached_users(): void
    {
        $log   = $this->createLog();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $log->users()->attach([$userA->id, $userB->id]);

        $this->assertCount(2, $log->fresh()->users);
    }
}
