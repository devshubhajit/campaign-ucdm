<?php

use App\Http\Controllers\Api\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

/*
| WhatsApp webhook is also registered in web.php so Meta Callback URLs
| continue to work at /api/whatsapp/webhook. Keep this file for clarity
| if api routing is still enabled in bootstrap/app.php.
*/
Route::get('/whatsapp/webhook', [WhatsappWebhookController::class, 'verify']);
Route::post('/whatsapp/webhook', [WhatsappWebhookController::class, 'handle']);
