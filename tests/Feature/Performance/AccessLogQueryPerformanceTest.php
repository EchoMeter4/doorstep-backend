<?php

namespace Tests\Feature\Performance;

use Tests\TestCase;
use App\Models\Organization;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccessLogQueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_index_responds_within_2000ms_for_large_dataset(): void
    {
        $org  = Organization::create(['name' => 'HQ']);
        $zone = Zone::create(['organization_id' => $org->id, 'name' => 'Main Gate', 'type' => 'pedestrian']);
        $user = User::factory()->create();

        $now  = now();
        $rows = [];
        for ($i = 0; $i < 1000; $i++) {
            $rows[] = [
                'log_code'         => Str::random(12),
                'zone_id'          => $zone->id,
                'action_type'      => 'zone_access',
                'is_authorized'    => $i % 2 === 0,
                'credential_type'  => 'credential',
                'credential_value' => str_pad((string) $i, 9, '0', STR_PAD_LEFT),
                'created_at'       => $now->copy()->subDays($i % 30)->toDateTimeString(),
                'updated_at'       => $now->toDateTimeString(),
            ];
        }
        DB::table('access_logs')->insert($rows);

        $start = microtime(true);
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/logs?from=2000-01-01&to=2099-12-31')
            ->assertOk();
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(2.0, $elapsed, "Query took {$elapsed}s — over the 2 s threshold");
    }
}
