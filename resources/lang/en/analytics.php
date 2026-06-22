<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Widget Titles
    |--------------------------------------------------------------------------
    */
    'widget_title' => 'WhatsApp Statistics from Meta',

    /*
    |--------------------------------------------------------------------------
    | Stat Labels
    |--------------------------------------------------------------------------
    */
    'messages_sent' => 'Messages Sent',
    'messages_delivered' => 'Messages Delivered',
    'total_conversations' => 'Total Conversations',
    'marketing_conversations' => 'Marketing Conversations',
    'utility_conversations' => 'Utility Conversations',
    'service_conversations' => 'Service Conversations',

    /*
    |--------------------------------------------------------------------------
    | Descriptions
    |--------------------------------------------------------------------------
    */
    'last_30_days' => 'Last 30 days',
    'last_7_days' => 'Last 7 days',
    'delivery_rate' => 'Delivery Rate',
    'read_rate' => 'Read Rate',
    'marketing_description' => 'Promotional and marketing messages',
    'utility_description' => 'Confirmations and updates',
    'service_description' => 'Responses to customer inquiries',

    /*
    |--------------------------------------------------------------------------
    | No Data
    |--------------------------------------------------------------------------
    */
    'no_data' => 'No data available',
    'no_data_description' => 'Check API settings',

    /*
    |--------------------------------------------------------------------------
    | Template Analytics
    |--------------------------------------------------------------------------
    */
    'template_analytics' => 'Template Analytics',
    'template_sent' => 'Times Sent',
    'template_delivered' => 'Times Delivered',
    'template_read' => 'Times Read',
    'template_clicked' => 'Times Clicked',
    'no_template_analytics' => 'No analytics available',
    'insights_not_enabled' => 'Template Insights not enabled',
    'insights_not_enabled_hint' => 'Click the "Enable Insights" button to enable this feature',
    'enable_insights' => 'Enable Insights',
    'enable_insights_confirm' => 'This will enable template analytics for your WhatsApp Business Account. Do you want to continue?',
    'insights_enabled' => 'Analytics enabled successfully',
    'insights_enable_failed' => 'Failed to enable analytics',
    'insights_enable_failed_hint' => 'This feature may not be available in your region (EU, UK, Japan)',
    'analytics_period' => 'Period: :start to :end',

    /*
    |--------------------------------------------------------------------------
    | Time Periods
    |--------------------------------------------------------------------------
    */
    'select_period' => 'Select period',
    'periods' => [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_7_days' => 'Last 7 days',
        'last_14_days' => 'Last 14 days',
        'last_30_days' => 'Last 30 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversion Rates
    |--------------------------------------------------------------------------
    */
    'conversion_rates' => 'Conversion Rates',
    'click_rate' => 'Click Rate',

    /*
    |--------------------------------------------------------------------------
    | Data Source Info
    |--------------------------------------------------------------------------
    */
    'data_source' => 'Data Source',
    'data_from_meta' => 'Meta WhatsApp Business API analytics',
    'data_cached_note' => 'Data is refreshed hourly',

    /*
    |--------------------------------------------------------------------------
    | Conversation Categories
    |--------------------------------------------------------------------------
    */
    'categories' => [
        'marketing' => 'Marketing',
        'utility' => 'Utility',
        'service' => 'Service',
        'authentication' => 'Authentication',
    ],
];
