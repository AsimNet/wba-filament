<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Page Labels
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Setup',
    'title' => 'WhatsApp Setup',
    'description' => 'A guided checklist to connect this panel to the WhatsApp Business API.',

    'simulation_banner' => 'Simulation mode is active. No real Meta API calls are made — all checks below run against simulated responses.',

    /*
    |--------------------------------------------------------------------------
    | Section Headers
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'credentials' => 'Connection status',
        'credentials_description' => 'Verify each credential against the Meta Graph API.',
        'webhook' => 'Webhook',
        'webhook_description' => 'Configure the callback URL and verify token in the Meta App dashboard.',
        'queue' => 'Queue worker',
        'queue_description' => 'Messages are sent through queued jobs — make sure a worker is running.',
        'test_message' => 'Send a test message',
        'test_message_description' => 'Dispatch a template message through the normal send pipeline to confirm everything works end to end.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'run_checks' => 'Run checks',
        'running' => 'Running checks...',
        'generate_token' => 'Generate verify token',
        'copy' => 'Copy',
        'copied' => 'Copied!',
        'send_test' => 'Send test message',
    ],

    'checks' => [
        'never_run' => 'Checks have not been run yet. Click "Run checks" to verify your connection.',
        'last_run' => 'Last run: :time',
        'simulated_badge' => 'Simulated',
    ],

    /*
    |--------------------------------------------------------------------------
    | Credential Checks
    |--------------------------------------------------------------------------
    */
    'credentials' => [
        'app_id' => 'App ID',
        'business_account_id' => 'WhatsApp Business Account ID (WABA)',
        'phone_number_id' => 'Phone Number ID',
        'access_token' => 'Access Token',

        'app_id_set' => 'Configured (only required for template media uploads).',
        'app_id_missing' => 'Not set. Optional, but required for uploading media headers to templates. Set WBA_APP_ID in your .env file.',
        'access_token_ok' => 'Token accepted by the Graph API.',
        'access_token_missing' => 'Not set. Set WBA_ACCESS_TOKEN in your .env file.',
        'business_account_id_ok' => 'Connected to WABA ":name".',
        'business_account_id_missing' => 'Not set. Set WBA_BUSINESS_ACCOUNT_ID in your .env file.',
        'phone_number_id_ok' => 'Verified phone number :number.',
        'phone_number_id_missing' => 'Not set. Set WBA_PHONE_NUMBER_ID in your .env file.',
        'needs_token' => 'Cannot verify without an access token.',
        'check_failed' => 'The Graph API rejected this credential.',
        'connection_error' => 'Could not reach the Graph API. Check your network or try again.',
    ],

    'status' => [
        'ok' => 'Connected',
        'failed' => 'Failed',
        'missing' => 'Missing',
        'warning' => 'Optional',
        'not_checked' => 'Not checked',
    ],

    'hints' => [
        'waba_portfolio_mixup' => 'This ID looks like a Business portfolio ID, not a WhatsApp Business Account (WABA) ID. In the Meta dashboard, open WhatsApp Manager and copy the ID shown under "WhatsApp Business Accounts" — not the ID of your Business portfolio.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook
    |--------------------------------------------------------------------------
    */
    'webhook' => [
        'callback_url' => 'Callback URL',
        'callback_url_help' => 'Paste this URL into your Meta App dashboard under WhatsApp > Configuration > Webhook.',
        'disabled' => 'Webhook routes are disabled (wba.webhook.enabled is false). Enable them to receive message status updates and incoming messages.',
        'verify_token' => 'Verify token',
        'verify_token_set' => 'A verify token is configured.',
        'verify_token_missing' => 'No verify token is set. Generate one below and add it to your .env file as WBA_WEBHOOK_VERIFY_TOKEN.',
        'generated_token_note' => 'Copy this token into your .env file as WBA_WEBHOOK_VERIFY_TOKEN, then paste the same value into the Meta dashboard. This page never writes to your .env file.',
        'last_event' => 'Last webhook event received: :time',
        'no_events' => 'No webhook events received yet.',
        'subscribe_note' => 'Remember to subscribe to the "messages" webhook field in the Meta App dashboard, otherwise no message or status events will be delivered.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'driver' => 'Queue driver: :driver',
        'sync_warning' => 'The queue driver is "sync": jobs run inline during web requests. This works for testing but a real queue worker is recommended for production.',
        'database_ok' => 'No stale pending jobs — the queue worker appears healthy.',
        'database_stale' => ':count pending job(s) older than 2 minutes. The queue worker may not be running — start one with "php artisan queue:work".',
        'info' => 'Using the ":driver" queue driver. Make sure a queue worker is running for this connection.',
        'unknown' => 'Could not determine queue health.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Test Message
    |--------------------------------------------------------------------------
    */
    'test' => [
        'phone' => 'Recipient phone number',
        'phone_placeholder' => '+966500000000',
        'phone_help' => 'Enter the phone number in international format.',
        'template' => 'Approved template',
        'template_help' => 'Only active, approved templates can be sent.',
        'no_templates' => 'No approved templates found. Sync your templates from Meta first (Templates page > Sync).',
        'invalid_phone' => 'Invalid phone number',
        'template_not_found' => 'The selected template could not be found.',
        'sent' => 'Test message queued',
        'sent_body' => 'Message #:id was dispatched through the send queue.',
    ],
];
