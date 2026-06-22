<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Navigation & Labels
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Connections',
    'model_label' => 'Connection',
    'plural_model_label' => 'Connections',

    /*
    |--------------------------------------------------------------------------
    | Sections
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'basic_info' => 'Basic information',
        'basic_info_description' => 'Choose the provider, connection name and status.',
        'credentials' => 'Credentials',
        'credentials_description' => 'Credentials are stored encrypted. Fields vary by provider.',
        'webhook' => 'Webhook',
        'webhook_description' => 'These values are used to verify incoming webhook requests.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'name' => 'Name',
        'name_placeholder' => 'e.g. Official account',
        'provider' => 'Provider',
        'is_default' => 'Default connection',
        'is_default_help' => 'Used when no other connection is specified. Only one default is allowed.',
        'is_active' => 'Active',
        'phone_number' => 'Phone number',
        'webhook_verify_token' => 'Webhook verify token',
        'webhook_secret' => 'Webhook secret',

        // Meta credentials
        'meta_api_url' => 'Meta API URL',
        'meta_app_id' => 'App ID',
        'meta_access_token' => 'Access token',
        'meta_phone_number_id' => 'Phone number ID',
        'meta_business_account_id' => 'Business account ID',

        // Faal credentials
        'faal_base_url' => 'Base URL',
        'faal_bearer_token' => 'Bearer token',
        'faal_template_namespace' => 'Template namespace',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'set_default' => 'Set as default',
        'test_connection' => 'Test connection',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'default_set' => 'Default connection updated',
        'test_success' => 'Connection successful',
        'test_failed' => 'Connection failed',
    ],

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */
    'table' => [
        'empty' => 'No connections',
        'empty_description' => 'Add a WhatsApp connection to start sending.',
    ],
];
