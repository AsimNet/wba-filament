<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Quick Replies Resource
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Quick Replies',
    'model_label' => 'Quick Reply',
    'plural_model_label' => 'Quick Replies',

    /*
    |--------------------------------------------------------------------------
    | Sections
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'basic_info' => 'Quick Reply Information',
        'content' => 'Content',
        'settings' => 'Settings',
        'live_preview' => 'Live Preview',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview' => [
        'empty_hint' => 'Start typing to see a live preview.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'title' => 'Title',
        'title_placeholder' => 'e.g., Greeting, Thank you, ...',
        'content' => 'Message Content',
        'content_placeholder' => 'Write the quick reply text here...',
        'content_help' => 'Maximum 4096 characters. You can use WhatsApp formatting (*bold* _italic_ ~strikethrough~).',
        'is_shared' => 'Share with Others',
        'is_shared_help' => 'Enabling this allows all users to see and use this quick reply.',
        'sort_order' => 'Display Order',
        'owner' => 'Owner',
        'created_at' => 'Created At',
    ],

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */
    'filters' => [
        'my_replies' => 'My Replies Only',
        'shared' => 'Shared Only',
    ],

    /*
    |--------------------------------------------------------------------------
    | Chat Center Integration
    |--------------------------------------------------------------------------
    */
    'chat_center' => [
        'title' => 'Quick Replies',
        'no_replies' => 'No Quick Replies',
        'no_replies_hint' => 'Create quick replies from the Quick Replies management page.',
        'manage_replies' => 'Manage Quick Replies',
        'select_reply' => 'Select a Quick Reply',
        'shared_badge' => 'Shared',
        'my_badge' => 'Private',
        'no_results' => 'No results found',
        'navigate' => 'to navigate',
        'select' => 'to select',
        'close' => 'to close',
    ],
];
