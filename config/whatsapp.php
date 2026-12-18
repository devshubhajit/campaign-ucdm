<?php

return [
    'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),
    'webhook_public_url' => env('WEBHOOK_PUBLIC_URL'),
    'allow_multiple_active_campaigns' => env('ALLOW_MULTIPLE_ACTIVE_CAMPAIGNS', false),
    'welcome_message' => 'Welcome to the Campaign Location Finder! Please share your live WhatsApp location so we can find the nearest booth for you.',
    'share_location_prompt' => 'Please share your live WhatsApp location to continue. Tap the attachment icon, choose Location, then tap Send Your Current Location.',
    'select_campaign_prompt' => 'Great! Your location is received. Which campaign are you interested in?',
    'campaign_selection_hint' => 'Reply with the campaign number (e.g. 1) or campaign name.',
    'invalid_campaign_selection' => 'Sorry, that campaign selection is not valid.',
    'no_active_campaign_message' => 'No active campaign is available right now. Please try again later.',
    'no_locations_message' => 'No locations are available for the selected campaign.',
    'unsupported_message' => 'Sorry, this message type is not supported. Please share your location using WhatsApp location sharing.',
    'restart_hint' => 'Send "hi" anytime to start a new search.',
    'error_message' => 'Something went wrong while processing your message. Please try again later.',
    'inactive_message' => 'The WhatsApp bot is currently inactive. Please contact the administrator.',
];
