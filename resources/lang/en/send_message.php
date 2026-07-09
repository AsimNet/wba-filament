<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Page Labels
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Send Message',
    'title' => 'Send WhatsApp Message',
    'description' => 'Send a WhatsApp message using an approved template',

    /*
    |--------------------------------------------------------------------------
    | Section Headers
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'recipient' => 'Recipient',
        'template' => 'Template',
        'parameters' => 'Parameters',
        'scheduling' => 'Scheduling',
        'preview' => 'Preview',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Labels
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'phone' => 'Phone Number',
        'phone_placeholder' => '+966500000000',
        'phone_help' => 'Enter phone number in international format',
        'template' => 'Template',
        'template_placeholder' => 'Select a template...',
        'parameters' => 'Parameters',
        'schedule' => 'Schedule Send',
        'scheduled_at' => 'Scheduled At',
        'image_url' => 'Image URL',
        'image_url_placeholder' => 'https://example.com/image.jpg',
        'image_url_help' => 'Header image URL (required for this template)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'send' => 'Send',
        'send_now' => 'Send Now',
        'schedule' => 'Schedule',
        'preview' => 'Preview',
        'reset' => 'Reset',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview' => [
        'title' => 'Message Preview',
        'recipient' => 'Recipient',
        'message' => 'Message',
        'no_template' => 'Select a template to see the preview',
        'fill_parameters' => 'Fill in parameters to see the full preview',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'success' => 'Message sent successfully',
        'success_body' => 'Message ID: :id',
        'scheduled' => 'Message scheduled successfully',
        'failed' => 'Failed to send message',
    ],

    /*
    |--------------------------------------------------------------------------
    | Info Messages
    |--------------------------------------------------------------------------
    */
    'info' => [
        'cancellation_info' => 'You can cancel the message within :minutes minute(s) of sending',
        'no_templates' => 'No approved templates found. Sync templates from Meta first.',
        'scheduling_help' => 'Leave empty to send immediately',
    ],

    /*
    |--------------------------------------------------------------------------
    | Errors
    |--------------------------------------------------------------------------
    */
    'errors' => [
        'invalid_phone' => 'Invalid phone number',
        'template_required' => 'A template must be selected',
        'api_error' => 'An error occurred connecting to WhatsApp API',
    ],
];
