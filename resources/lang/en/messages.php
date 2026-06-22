<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Resource Labels
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Message Logs',
    'model_label' => 'Message',
    'plural_model_label' => 'Messages',

    /*
    |--------------------------------------------------------------------------
    | Section Headers
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'recipient' => 'Recipient',
        'content' => 'Content',
        'status' => 'Status',
        'timeline' => 'Timeline',
        'metadata' => 'Metadata',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Labels
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'id' => 'ID',
        'recipient' => 'Recipient',
        'recipient_phone' => 'Phone Number',
        'template' => 'Template',
        'status' => 'Status',
        'parameters' => 'Parameters',
        'metadata' => 'Metadata',
        'waba_message_id' => 'WABA Message ID',
        'scheduled_at' => 'Scheduled At',
        'cancellable_until' => 'Cancellable Until',
        'sent_at' => 'Sent At',
        'delivered_at' => 'Delivered At',
        'read_at' => 'Read At',
        'failed_at' => 'Failed At',
        'cancelled_at' => 'Cancelled At',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'last_status_updated_at' => 'Last status update (webhook)',
        'failure_reason' => 'Failure Reason',
        'failure_code' => 'Failure Code',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'cancel' => 'Cancel',
        'cancel_description' => 'Cancel this message before it is sent',
        'retry' => 'Retry',
        'retry_description' => 'Retry sending the failed message',
        'preview' => 'Preview',
        'view_details' => 'View Details',
        'cancel_selected' => 'Cancel Selected',
        'sync_status' => 'Sync Status',
        'sync_selected_statuses' => 'Sync Status for Selected',
        'retry_failed' => 'Retry Failed',
    ],

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */
    'filters' => [
        'status' => 'Status',
        'template' => 'Template',
        'connection' => 'Connection',
        'campaign' => 'Campaign',
        'recipient' => 'Recipient',
        'cancellable' => 'Cancellable',
        'waba_message_id' => 'WABA Message ID',
        'missing_waba_id' => 'Missing WABA ID',
        'date_range' => 'Date Range',
        'from' => 'From',
        'until' => 'Until',
    ],

    /*
    |--------------------------------------------------------------------------
    | Table Headers
    |--------------------------------------------------------------------------
    */
    'table' => [
        'empty' => 'No messages found',
        'empty_description' => 'No messages have been sent yet',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview' => [
        'title' => 'Message Preview',
        'recipient' => 'Recipient',
        'content' => 'Content',
        'parameters' => 'Used Parameters',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'cancelled' => 'Message cancelled successfully',
        'cancel_failed' => 'Failed to cancel message',
        'retry_queued' => 'Message queued for retry',
        'bulk_cancelled' => 'Cancelled :count message(s)',
        'status_synced' => 'Status refreshed successfully',
        'status_sync_failed' => 'Failed to refresh status',
        'status_sync_not_supported' => 'Status refresh is not supported by this provider; rely on webhooks.',
        'bulk_status_synced' => 'Updated :count of :total message(s)',
        'bulk_retry' => 'Retried :count message(s)',
    ],

    'tooltips' => [
        'last_status_updated_at' => 'Latest change received via webhook (sent/delivered/read/failed).',
    ],

    'webhook_notice' => 'Statuses update automatically via webhook. Manual refresh is not supported by this provider.',

    /*
    |--------------------------------------------------------------------------
    | MM Lite (Marketing Messages Lite)
    |--------------------------------------------------------------------------
    */
    'mm_lite' => [
        'not_configured' => 'WhatsApp Business API is not configured. Please set your credentials first.',
        'checking_status' => 'Checking Marketing Messages Lite (MM Lite) status...',
        'field' => 'Field',
        'value' => 'Value',
        'onboarding_status' => 'Onboarding Status',
        'lite_api_status' => 'MM Lite API Status',
        'eligible_hint' => 'Your account is eligible for MM Lite. You can onboard from the WhatsApp Business settings.',
        'tos_signed' => 'Terms of Service signed. MM Lite can now be enabled.',
        'enabled' => 'MM Lite is active. You can set WBA_MM_LITE_ENABLED=true in your configuration.',
        'unknown' => 'Unknown',
    ],

    /*
    |--------------------------------------------------------------------------
    | Status Descriptions
    |--------------------------------------------------------------------------
    */
    'status_descriptions' => [
        'pending' => 'Message is waiting to be processed',
        'queued' => 'Message is queued for sending',
        'sent' => 'Message has been sent to WhatsApp',
        'delivered' => 'Message has been delivered to the recipient\'s device',
        'read' => 'Recipient has read the message',
        'failed' => 'Failed to send the message',
        'cancelled' => 'Message was cancelled before sending',
    ],
];
