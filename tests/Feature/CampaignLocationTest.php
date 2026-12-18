<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CampaignLocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_google_map_link_is_auto_generated(): void
    {
        $campaign = Campaign::create(['name' => 'Test', 'status' => 'active']);

        $location = CampaignLocation::create([
            'campaign_id' => $campaign->id,
            'booth_name' => 'Test Booth',
            'latitude' => 25.760485,
            'longitude' => 88.245853,
        ]);

        $this->assertEquals(
            'https://www.google.com/maps?q=25.760485,88.245853',
            $location->google_map_link
        );
    }

    public function test_location_import_skips_invalid_rows(): void
    {
        $campaign = Campaign::create(['name' => 'Import Test', 'status' => 'active']);

        $csv = "Block,Sl No.,Booth Name,Latitude,Longitude,Google Map Link\n";
        $csv .= "Hemtabad,1,Valid Booth,25.760485,88.245853,\n";
        $csv .= "Hemtabad,2,,invalid,invalid,\n";

        $file = UploadedFile::fake()->createWithContent('locations.csv', $csv);

        $response = $this->postJson("/api/campaigns/{$campaign->id}/locations/import", [
            'file' => $file,
        ]);

        $response->assertOk()
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('skipped', 1);

        $this->assertEquals(1, CampaignLocation::where('campaign_id', $campaign->id)->count());
    }

    public function test_location_import_accepts_lattitude_column_typo(): void
    {
        $campaign = Campaign::create(['name' => 'Lattitude Test', 'status' => 'active']);

        $csv = "Block,Sl No.,Booth Name,Lattitude,Longitude\n";
        $csv .= "Hemtabad,1,Test Booth,25.760485,88.245853\n";

        $file = UploadedFile::fake()->createWithContent('locations.csv', $csv);

        $response = $this->postJson("/api/campaigns/{$campaign->id}/locations/import", [
            'file' => $file,
        ]);

        $response->assertOk()->assertJsonPath('imported', 1);
    }

    public function test_location_import_skips_out_of_range_coordinates(): void
    {
        $campaign = Campaign::create(['name' => 'Range Test', 'status' => 'active']);

        $csv = "Block,Sl No.,Booth Name,Latitude,Longitude\n";
        $csv .= "Chopra,1,Bad Booth,26.42,264104449\n";

        $file = UploadedFile::fake()->createWithContent('locations.csv', $csv);

        $response = $this->postJson("/api/campaigns/{$campaign->id}/locations/import", [
            'file' => $file,
        ]);

        $response->assertOk()
            ->assertJsonPath('imported', 0)
            ->assertJsonPath('skipped', 1);

        $this->assertEquals(0, CampaignLocation::where('campaign_id', $campaign->id)->count());
    }
}
