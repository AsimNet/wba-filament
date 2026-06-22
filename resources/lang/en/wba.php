<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Navigation & General
    |--------------------------------------------------------------------------
    */
    'navigation_group' => 'WhatsApp',
    'plugin_name' => 'WhatsApp Business',

    /*
    |--------------------------------------------------------------------------
    | Message Status Labels
    |--------------------------------------------------------------------------
    */
    'status' => [
        'pending' => 'Pending',
        'queued' => 'Queued',
        'sent' => 'Sent',
        'delivered' => 'Delivered',
        'read' => 'Read',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ],

    /*
    |--------------------------------------------------------------------------
    | Template Status Labels
    |--------------------------------------------------------------------------
    */
    'template_status' => [
        'approved' => 'Approved',
        'pending' => 'Pending',
        'rejected' => 'Rejected',
    ],

    /*
    |--------------------------------------------------------------------------
    | Language Labels
    |--------------------------------------------------------------------------
    */
    'languages' => [
        'ar' => 'Arabic',
        'en' => 'English',
        'en_US' => 'English (US)',
        'en_GB' => 'English (UK)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Template Categories
    |--------------------------------------------------------------------------
    */
    'categories' => [
        'marketing' => 'Marketing',
        'utility' => 'Utility',
        'authentication' => 'Authentication',
    ],

    /*
    |--------------------------------------------------------------------------
    | Common Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'send' => 'Send',
        'cancel' => 'Cancel',
        'retry' => 'Retry',
        'preview' => 'Preview',
        'sync' => 'Sync',
        'view' => 'View',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'create' => 'Create',
        'save' => 'Save',
        'close' => 'Close',
        'confirm' => 'Confirm',
        'refresh' => 'Refresh',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'message_sent' => 'Message sent successfully',
        'message_queued' => 'Message queued for sending',
        'message_cancelled' => 'Message cancelled',
        'message_retry_queued' => 'Message queued for retry',
        'templates_synced' => 'Synced :count templates from the provider',
        'sync_failed' => 'Failed to sync templates',
        'cancel_failed' => 'Failed to cancel message - it may have already been sent',
        'template_created' => 'Template created successfully',
        'template_updated' => 'Template updated successfully',
        'template_deleted' => 'Template deleted successfully',
        'connection_success' => 'Connection successful',
        'connection_failed' => 'Connection failed',
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation Messages
    |--------------------------------------------------------------------------
    */
    'validation' => [
        'phone_required' => 'Phone number is required',
        'phone_invalid' => 'Invalid phone number',
        'template_required' => 'Template is required',
        'template_not_found' => 'Template not found',
        'parameters_required' => 'Parameters are required',
        'insufficient_parameters' => 'Insufficient parameters provided',
        'api_not_configured' => 'API settings are incomplete',
    ],

    /*
    |--------------------------------------------------------------------------
    | Confirmations
    |--------------------------------------------------------------------------
    */
    'confirmations' => [
        'cancel_message' => 'Are you sure you want to cancel this message?',
        'retry_message' => 'Do you want to retry sending this message?',
        'sync_templates' => 'Do you want to sync templates from Meta?',
        'delete_template' => 'Are you sure you want to delete this template?',
    ],

    /*
    |--------------------------------------------------------------------------
    | Info Messages
    |--------------------------------------------------------------------------
    */
    'info' => [
        'cancellation_window' => 'Message can be cancelled within :minutes minute(s) of sending',
        'no_templates' => 'No approved templates found. Sync templates from Meta.',
        'scheduling_info' => 'Message will be sent at the scheduled time',
        'preview_info' => 'This is a preview of the message with the specified variables',
    ],

    /*
    |--------------------------------------------------------------------------
    | Time Labels
    |--------------------------------------------------------------------------
    */
    'time' => [
        'minute' => 'minute',
        'minutes' => 'minutes',
        'hour' => 'hour',
        'hours' => 'hours',
        'day' => 'day',
        'days' => 'days',
        'ago' => 'ago',
    ],

    /*
    |--------------------------------------------------------------------------
    | Errors
    |--------------------------------------------------------------------------
    */
    'errors' => [
        'unauthorized' => 'You are not authorized to perform this action',
        'not_configured' => 'WhatsApp settings are incomplete',
        'send_failed' => 'Failed to send the message',
    ],

    /*
    |--------------------------------------------------------------------------
    | Stats Widget
    |--------------------------------------------------------------------------
    */
    'stats' => [
        'total_messages' => 'Total Messages',
        'total_description' => 'All messages sent',
        'sent_today' => 'Sent Today',
        'sent_today_description' => 'Messages sent today',
        'delivered' => 'Delivered',
        'delivery_rate' => 'delivery rate',
        'read' => 'Read',
        'read_rate' => 'read rate',
        'failed' => 'Failed',
        'failure_rate' => 'failure rate',
        'pending' => 'Pending',
        'pending_description' => 'Messages waiting to be sent',
    ],
];
