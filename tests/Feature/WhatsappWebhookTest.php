<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignLocation;
use App\Models\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\WhatsappSetting::create([
            'phone_number' => '15551906738',
            'phone_number_id' => '123456789',
            'business_account_id' => '987654321',
            'app_id' => '1122334455',
            'access_token' => 'test-access-token',
            'verify_token' => 'test-verify-token',
            'status' => 'active',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);
    }

    public function test_webhook_verification(): void
    {
        $response = $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=test-verify-token&hub_challenge=CHALLENGE123');

        $response->assertOk();
        $response->assertSee('CHALLENGE123');
    }

    public function test_webhook_verification_with_token_via_url(): void
    {
        $response = $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_challenge=CHALLENGE456&tokenViaURL=test-verify-token');

        $response->assertOk();
        $response->assertSee('CHALLENGE456');
    }

    public function test_text_message_webhook(): void
    {
        $payload = $this->buildPayload('text', [
            'from' => '919876543210',
            'id' => 'msg-1',
            'type' => 'text',
            'text' => ['body' => 'hello'],
        ]);

        $this->postJson('/api/whatsapp/webhook', $payload)->assertOk();

        $this->assertDatabaseHas('whatsapp_messages', [
            'phone_number' => '919876543210',
            'direction' => 'outgoing',
            'message_type' => 'text',
            'status' => 'sent',
        ]);

        Http::assertSent(function ($request) {
            return str_contains($request->body(), 'Welcome to the Campaign Location Finder');
        });
    }

    public function test_location_webhook_with_nearest_booths(): void
    {
        $campaign = Campaign::create([
            'name' => 'Active Drive',
            'status' => 'active',
            'nearest_location_limit' => 2,
        ]);

        CampaignLocation::create([
            'campaign_id' => $campaign->id,
            'block' => 'Hemtabad',
            'booth_name' => 'Garura AWC',
            'latitude' => 25.760485,
            'longitude' => 88.245853,
        ]);

        $payload = $this->buildPayload('location', [
            'from' => '919876543210',
            'id' => 'msg-2',
            'type' => 'location',
            'location' => ['latitude' => 25.76, 'longitude' => 88.245],
        ]);

        $this->postJson('/api/whatsapp/webhook', $payload)->assertOk();

        $log = WhatsappMessage::where('direction', 'outgoing')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Garura AWC', $log->message_body);
        $this->assertStringContainsString('Hemtabad', $log->message_body);
    }

    public function test_no_active_campaign_response(): void
    {
        $payload = $this->buildPayload('location', [
            'from' => '919876543210',
            'id' => 'msg-3',
            'type' => 'location',
            'location' => ['latitude' => 25.76, 'longitude' => 88.245],
        ]);

        $this->postJson('/api/whatsapp/webhook', $payload)->assertOk();

        $this->assertDatabaseHas('whatsapp_messages', [
            'phone_number' => '919876543210',
            'direction' => 'outgoing',
            'message_body' => config('whatsapp.no_active_campaign_message'),
        ]);
    }

    public function test_no_locations_response(): void
    {
        Campaign::create(['name' => 'Empty Campaign', 'status' => 'active']);

        $payload = $this->buildPayload('location', [
            'from' => '919876543210',
            'id' => 'msg-4',
            'type' => 'location',
            'location' => ['latitude' => 25.76, 'longitude' => 88.245],
        ]);

        $this->postJson('/api/whatsapp/webhook', $payload)->assertOk();

        $this->assertDatabaseHas('whatsapp_messages', [
            'phone_number' => '919876543210',
            'direction' => 'outgoing',
            'message_body' => config('whatsapp.no_locations_message'),
        ]);
    }

    private function buildPayload(string $type, array $message): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => [
                            'display_phone_number' => '15551906738',
                            'phone_number_id' => '123456789',
                        ],
                        'contacts' => [[
                            'wa_id' => $message['from'],
                        ]],
                        'messages' => [$message],
                    ],
                ]],
            ]],
        ];
    }
}
