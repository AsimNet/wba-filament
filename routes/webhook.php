<?php

use Asimnet\WbaFilament\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WBA Webhook Routes
|--------------------------------------------------------------------------
|
| These routes handle incoming webhooks from Meta's WhatsApp Business API.
| The verification endpoint responds to Meta's challenge request during
| webhook setup, and the POST endpoint processes status updates.
|
*/

Route::prefix(config('wba.webhook.path', 'wba/webhook'))
    ->middleware(config('wba.webhook.middleware', []))
    ->group(function () {
        // Webhook verification (GET request from Meta)
        Route::get('/', [WebhookController::class, 'verify'])
            ->name('wba.webhook.verify');

        // Webhook handler (POST request from Meta)
        Route::post('/', [WebhookController::class, 'handle'])
            ->name('wba.webhook.handle');
    });
