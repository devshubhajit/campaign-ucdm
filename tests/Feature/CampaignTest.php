<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_admin_can_create_campaign(): void
    {
        $response = $this->postJson('/api/campaigns', [
            'name' => 'Polio Drive 2026',
            'description' => 'State-wide vaccination',
            'status' => 'inactive',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'nearest_location_limit' => 3,
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Polio Drive 2026');

        $this->assertDatabaseHas('campaigns', ['name' => 'Polio Drive 2026']);
    }

    public function test_activating_campaign_deactivates_others(): void
    {
        $first = Campaign::create(['name' => 'First', 'status' => 'active']);
        $second = Campaign::create(['name' => 'Second', 'status' => 'inactive']);

        $this->postJson("/api/campaigns/{$second->id}/activate")
            ->assertOk()
            ->assertJsonPath('status', 'active');

        $this->assertEquals('inactive', $first->fresh()->status);
        $this->assertEquals('active', $second->fresh()->status);
    }
}
