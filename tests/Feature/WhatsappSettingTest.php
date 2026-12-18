<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WhatsappSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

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

    public function test_simulate_incoming_message_triggers_bot_response(): void
    {
        $response = $this->postJson('/api/whatsapp-settings/test', [
            'phone_number' => '919876543210',
            'message' => 'hello',
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 'sent');
        $response->assertJsonStructure(['message', 'bot_reply', 'status']);

        $this->assertDatabaseHas('whatsapp_messages', [
            'phone_number' => '919876543210',
            'direction' => 'incoming',
            'message_body' => 'hello',
        ]);

        $this->assertNotNull(WhatsappMessage::where('direction', 'outgoing')->first()?->message_body);

        Http::assertSent(function ($request) {
            return str_contains($request->body(), 'Welcome to the Campaign Location Finder');
        });
    }

    public function test_simulate_incoming_message_requires_active_settings(): void
    {
        \App\Models\WhatsappSetting::query()->update(['status' => 'inactive']);

        $response = $this->postJson('/api/whatsapp-settings/test', [
            'phone_number' => '919876543210',
            'message' => 'hello',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'WhatsApp settings must be active before testing bot responses.');
    }
}
