@extends('layouts.admin')

@section('title', 'WhatsApp Settings')

@section('content')
@php
    $base = $webhook_base_url ?: explode('?', (string) $webhook_url)[0];
    $callbackUrl = $verify_token
        ? $base.'?tokenViaURL='.rawurlencode($verify_token)
        : ($webhook_url ?: $webhook_base_url);
@endphp
<div>
    <div class="page-header">
        <div>
            <h2>WhatsApp Settings</h2>
            <p class="muted">Configure Meta WhatsApp Cloud API credentials and webhook details.</p>
        </div>
    </div>

    <form class="card whatsapp-settings-form" method="POST" action="{{ route('whatsapp-settings.store') }}">
        @csrf

        <div class="alert alert-meta">
            <strong>Important:</strong> To run Meta conversion ads with WhatsApp, first verify your number on
            WhatsApp Business App, connect it to your Meta Page, then migrate it to WhatsApp Business API
            for seamless ad integration.
        </div>

        <div class="whatsapp-settings-section">
            <ol class="whatsapp-settings-steps">
                <li>The process of creating a permanent access token is explained in detail in the Facebook Docs.</li>
                <li>Once you have the permanent access token, enter it here.</li>
            </ol>

            <label class="full-width">
                Permanent access token<span class="required-mark" aria-hidden="true">*</span>
                @if ($access_token_set)
                    <span class="muted"> (leave blank to keep existing)</span>
                @endif
                <input
                    type="password"
                    name="access_token"
                    value="{{ old('access_token') }}"
                    placeholder="{{ $access_token_set ? '••••••••' : 'Enter permanent access token' }}"
                    @if (! $access_token_set) required @endif
                >
            </label>
        </div>

        <div class="whatsapp-settings-section">
            <h3>Step 3: Get your Account ID and Phone number ID</h3>
            <ol class="whatsapp-settings-steps">
                <li>In the Facebook app, in WhatsApp -&gt; API Setup, you will find your Phone number ID and your WhatsApp Business Account ID.</li>
                <li>Copy them and enter here.</li>
            </ol>

            <div class="form-grid">
                <label>
                    Phone Number<span class="required-mark" aria-hidden="true">*</span>
                    <input name="phone_number" value="{{ old('phone_number', $phone_number) }}" placeholder="919050963338" required>
                </label>
                <label>
                    Phone Number ID<span class="required-mark" aria-hidden="true">*</span>
                    <input name="phone_number_id" value="{{ old('phone_number_id', $phone_number_id) }}" placeholder="1158033297396864" required>
                </label>
                <label>
                    WhatsApp Business Account ID<span class="required-mark" aria-hidden="true">*</span>
                    <input name="business_account_id" value="{{ old('business_account_id', $business_account_id) }}" placeholder="965765466292505" required>
                </label>
                <label>
                    App ID<span class="required-mark" aria-hidden="true">*</span>
                    <input name="app_id" value="{{ old('app_id', $app_id) }}" placeholder="1437055956428122" required>
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="inactive" @selected(old('status', $status) === 'inactive')>Inactive</option>
                        <option value="active" @selected(old('status', $status) === 'active')>Active</option>
                    </select>
                </label>
            </div>
        </div>

        <div class="whatsapp-settings-section whatsapp-webhook-section">
            <h3>Webhook Configuration (Receive Messages)</h3>
            <ol class="whatsapp-settings-steps">
                <li>Open Meta Developer Console -&gt; WhatsApp -&gt; Configuration.</li>
                <li>Paste the <strong>Callback URL</strong> and <strong>Verify Token</strong> below into webhook settings.</li>
                <li>Subscribe to the <strong>messages</strong> field and save.</li>
            </ol>

            @if ($webhook_is_local)
                <div class="alert alert-error">
                    <strong>Webhook not reachable by Meta:</strong> Your callback URL points to localhost.
                    Meta cannot send incoming messages to your computer directly. Use a public tunnel such as ngrok,
                    then set <code>WEBHOOK_PUBLIC_URL</code> in your backend <code>.env</code> file and use that public URL
                    as the Callback URL in Meta.
                </div>
            @endif

            <div class="webhook-fields">
                <label class="full-width">
                    Callback URL
                    <div class="copyable-field">
                        <input id="callback-url" value="{{ $callbackUrl }}" readonly placeholder="Save settings to generate callback URL">
                        <button type="button" class="btn btn-secondary copyable-field__btn" data-copy="callback-url" data-copy-label="Callback URL" title="Copy callback URL">
                            Copy
                        </button>
                    </div>
                    <small class="muted">Paste this full URL in Meta webhook Callback URL field (includes verify token).</small>
                </label>

                <label class="full-width">
                    Verify Token<span class="required-mark" aria-hidden="true">*</span>
                    <div class="copyable-field">
                        <input
                            id="verify-token"
                            name="verify_token"
                            value="{{ old('verify_token', $verify_token) }}"
                            placeholder="Enter a custom verify token"
                            required
                        >
                        <button type="button" class="btn btn-secondary copyable-field__btn" data-copy="verify-token" data-copy-label="Verify token" title="Copy verify token">
                            Copy
                        </button>
                    </div>
                    <small class="muted">Use the same verify token in Meta webhook settings.</small>
                </label>
            </div>
        </div>

        <div class="form-actions full-width">
            <a href="{{ route('campaigns.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>

    <div class="card form-grid" style="margin-top: 1.5rem;">
        <h3>Test Bot Response</h3>
        <p class="muted full-width">
            Simulates an incoming WhatsApp message and runs the same bot flow as the webhook.
            Use keywords like <strong>hello</strong> or <strong>hi</strong> to restart the conversation.
        </p>
        <form method="POST" action="{{ route('whatsapp-settings.test') }}" class="form-grid full-width" style="display: contents;">
            @csrf
            <label>
                User Phone Number (with country code, no +)
                <input name="phone_number" value="{{ old('phone_number') }}" placeholder="Enter user phone number" required>
            </label>
            <label class="full-width">
                Incoming Message
                <textarea name="message" rows="3" placeholder="hello">{{ old('message', 'hello') }}</textarea>
            </label>
            <div class="form-actions full-width">
                <a href="{{ url()->previous() }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-secondary">Simulate Incoming Message</button>
            </div>
        </form>
    </div>
</div>
@endsection
