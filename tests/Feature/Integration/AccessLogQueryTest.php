<?php

namespace Tests\Feature\Integration;

use Tests\TestCase;
use App\Models\AccessLog;
use App\Models\Organization;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

class AccessLogQueryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();

        $org        = Organization::create(['name' => 'HQ']);
        $this->zone = Zone::create(['organization_id' => $org->id, 'name' => 'Gate', 'type' => 'pedestrian']);
        $this->user = User::factory()->create();
    }

    private function createLog(string $date): AccessLog
    {
        return AccessLog::create([
            'log_code'         => Str::random(12),
            'zone_id'          => $this->zone->id,
            'action_type'      => 'zone_access',
            'is_authorized'    => true,
            'credential_type'  => 'credential',
            'credential_value' => '100124001',
            'created_at'       => $date,
        ]);
    }

    public function test_logs_filtered_by_date_range(): void
    {
        $this->createLog('2025-03-01 10:00:00');
        $this->createLog('2025-03-15 10:00:00');
        $this->createLog('2025-04-01 10:00:00');

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/logs?from=2025-03-01&to=2025-03-31')
            ->assertOk();

        $this->assertCount(2, $response->json('logs'));
    }

    public function test_log_response_includes_users_and_zone(): void
    {
        $log = $this->createLog('2025-03-10 10:00:00');
        $log->users()->attach($this->user->id);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/logs?from=2025-03-01&to=2025-03-31')
            ->assertOk();

        $entry = $response->json('logs.0');
        $this->assertArrayHasKey('users', $entry);
        $this->assertArrayHasKey('zone', $entry);
    }

    public function test_logs_require_from_and_to_parameters(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/logs')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from', 'to']);
    }
}
