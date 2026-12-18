<?php

namespace App\Http\Controllers;

use App\Models\WhatsappMessage;
use App\Models\WhatsappSetting;
use App\Services\WhatsAppWebhookHandler;
use App\Support\WhatsAppPhoneNumber;
use App\Support\WhatsAppWebhookUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsappSettingController extends Controller
{
    public function show(): View
    {
        $setting = WhatsappSetting::current();

        $data = [
            'phone_number' => $setting?->phone_number ?? '',
            'phone_number_id' => $setting?->phone_number_id ?? '',
            'business_account_id' => $setting?->business_account_id ?? '',
            'app_id' => $setting?->app_id ?? '',
            'verify_token' => $setting?->verify_token ?? '',
            'status' => $setting?->status ?? 'inactive',
            'access_token_set' => ! empty($setting?->access_token),
            'webhook_url' => WhatsAppWebhookUrl::resolve($setting?->verify_token),
            'webhook_base_url' => WhatsAppWebhookUrl::baseUrl(),
            'webhook_is_local' => WhatsAppWebhookUrl::isLocal(),
        ];

        return view('whatsapp.settings', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $setting = WhatsappSetting::current();

        $validated = $request->validate([
            'phone_number' => 'required|string|max:25',
            'phone_number_id' => 'required|string|max:255',
            'business_account_id' => 'required|string|max:255',
            'app_id' => 'required|string|max:255',
            'access_token' => [empty($setting?->access_token) ? 'required' : 'nullable', 'string'],
            'verify_token' => 'required|string',
            'status' => 'nullable|in:active,inactive',
        ]);

        $data = [
            'phone_number' => $validated['phone_number'] ?? null,
            'phone_number_id' => $validated['phone_number_id'],
            'business_account_id' => $validated['business_account_id'] ?? null,
            'app_id' => $validated['app_id'] ?? null,
            'verify_token' => $validated['verify_token'],
            'webhook_url' => WhatsAppWebhookUrl::resolve($validated['verify_token']),
            'status' => $validated['status'] ?? 'active',
        ];

        if (! empty($validated['access_token'])) {
            $data['access_token'] = $validated['access_token'];
        } elseif ($setting) {
            $data['access_token'] = $setting->access_token;
        }

        if ($setting) {
            $setting->update($data);
        } else {
            WhatsappSetting::create($data);
        }

        return redirect()
            ->route('whatsapp-settings.show')
            ->with('success', 'WhatsApp settings saved successfully.');
    }

    public function test(Request $request, WhatsAppWebhookHandler $handler): RedirectResponse
    {
        $validated = $request->validate([
            'phone_number' => 'required|string|regex:/^\d{10,15}$/',
            'message' => 'nullable|string|max:1000',
        ]);

        $setting = WhatsappSetting::active();

        if (! $setting) {
            return redirect()
                ->route('whatsapp-settings.show')
                ->with('error', 'WhatsApp settings must be active before testing bot responses.');
        }

        $phone = WhatsAppPhoneNumber::normalize($validated['phone_number']);
        $messageText = trim($validated['message'] ?? 'hello');

        if ($messageText === '') {
            return redirect()
                ->route('whatsapp-settings.show')
                ->with('error', 'Message cannot be empty.')
                ->withInput();
        }

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => [
                            'display_phone_number' => $setting->phone_number,
                            'phone_number_id' => $setting->phone_number_id,
                        ],
                        'contacts' => [[
                            'wa_id' => $phone,
                        ]],
                        'messages' => [[
                            'from' => $phone,
                            'id' => 'test-'.uniqid(),
                            'type' => 'text',
                            'text' => ['body' => $messageText],
                        ]],
                    ],
                ]],
            ]],
        ];

        try {
            $handler->handle($payload);
        } catch (\Throwable $e) {
            return redirect()
                ->route('whatsapp-settings.show')
                ->with('error', 'Bot response failed: '.$e->getMessage())
                ->withInput();
        }

        $reply = WhatsappMessage::query()
            ->where('phone_number', $phone)
            ->where('direction', 'outgoing')
            ->latest('id')
            ->first();

        $successText = $reply?->message_body
            ? "Incoming message processed successfully.\n\nBot reply:\n{$reply->message_body}"
            : 'Incoming message processed successfully.';

        return redirect()
            ->route('whatsapp-settings.show')
            ->with('success', $successText);
    }
}
