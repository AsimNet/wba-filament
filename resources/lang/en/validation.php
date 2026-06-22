<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Phone Validation
    |--------------------------------------------------------------------------
    */
    'phone' => [
        'required' => 'Phone number is required',
        'invalid' => 'Invalid phone number',
        'format' => 'Phone number must be in international format (e.g., +966500000000)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Template Validation
    |--------------------------------------------------------------------------
    */
    'template' => [
        'required' => 'Template is required',
        'not_found' => 'Template not found',
        'not_approved' => 'Template is not approved',
        'not_active' => 'Template is not active',
        'name_required' => 'Template name is required',
        'meta_name_required' => 'Meta template name is required',
        'language_required' => 'Template language is required',
    ],

    /*
    |--------------------------------------------------------------------------
    | Parameters Validation
    |--------------------------------------------------------------------------
    */
    'parameters' => [
        'required' => 'Parameters are required',
        'insufficient' => 'Number of parameters provided (:provided) is less than required (:required)',
        'invalid_type' => 'Invalid parameter type',
        'missing' => 'Parameter :name is required',
    ],

    /*
    |--------------------------------------------------------------------------
    | API Validation
    |--------------------------------------------------------------------------
    */
    'api' => [
        'not_configured' => 'WhatsApp Business API settings are incomplete',
        'app_id_required' => 'App ID is required for media uploads. Please configure WBA_APP_ID.',
        'connection_failed' => 'Failed to connect to WhatsApp Business API',
        'invalid_token' => 'Access token is invalid or expired',
        'rate_limited' => 'Rate limit exceeded. Please try again later',
        'invalid_credentials' => 'Invalid credentials',
        'max_buttons_exceeded' => 'Maximum of 3 buttons allowed',
        'menu_not_active' => 'Interactive menu is not active',
        'menu_no_items' => 'Interactive menu has no items',
    ],

    /*
    |--------------------------------------------------------------------------
    | File Validation
    |--------------------------------------------------------------------------
    */
    'file' => [
        'not_found' => 'File not found',
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload Validation
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'session_failed' => 'Failed to create upload session',
        'no_session_id' => 'No upload session ID returned',
        'file_failed' => 'Failed to upload file',
        'no_handle' => 'No file handle returned from upload',
        'download_failed' => 'Failed to download media from URL',
    ],

    /*
    |--------------------------------------------------------------------------
    | Message Validation
    |--------------------------------------------------------------------------
    */
    'message' => [
        'already_sent' => 'Message has already been sent',
        'already_cancelled' => 'Message is already cancelled',
        'cannot_cancel' => 'This message cannot be cancelled',
        'cannot_retry' => 'This message cannot be retried',
        'schedule_past' => 'Cannot schedule a message in the past',
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Validation
    |--------------------------------------------------------------------------
    */
    'webhook' => [
        'invalid_signature' => 'Invalid request signature',
        'invalid_payload' => 'Invalid request payload',
        'verification_failed' => 'Webhook verification failed',
    ],
];
