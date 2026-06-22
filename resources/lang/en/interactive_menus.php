<?php

return [
    'navigation_label' => 'Interactive Menus',
    'model_label' => 'Interactive Menu',
    'plural_model_label' => 'Interactive Menus',

    'sections' => [
        'basic_info' => 'Basic Information',
        'menu_items' => 'Menu Items',
    ],

    'fields' => [
        'name' => 'Menu Name',
        'name_placeholder' => 'e.g., Welcome Menu',
        'type' => 'Menu Type',
        'type_help' => 'Buttons: up to 3 options. List: up to 10 options.',
        'body_text' => 'Message Text',
        'body_text_placeholder' => 'The main message text that will be shown to the user',
        'header_text' => 'Header',
        'header_text_placeholder' => 'Optional header (max 60 characters)',
        'footer_text' => 'Footer',
        'footer_text_placeholder' => 'Optional footer text (max 60 characters)',
        'button_text' => 'Menu Button Text',
        'button_text_placeholder' => 'e.g., Choose from menu',
        'button_text_help' => 'The text shown on the button to open the list',
        'is_welcome_menu' => 'Welcome Menu',
        'is_welcome_menu_help' => 'Automatically send this menu when a new conversation starts',
        'is_active' => 'Active',
        'sort_order' => 'Sort Order',
        'items_count' => 'Items Count',
        'created_at' => 'Created At',

        // Menu items
        'item_id' => 'Item ID',
        'item_title' => 'Item Title',
        'item_title_placeholder' => 'The text shown on the button',
        'item_description' => 'Item Description',
        'item_description_placeholder' => 'Additional description (for lists only)',
        'action_type' => 'Action Type',
        'action_value' => 'Action Value',
        'action_value_text_placeholder' => 'The text reply that will be sent when clicked',
        'action_value_url_placeholder' => 'https://example.com',
        'action_value_whatsapp_placeholder' => '+966500000000',
        'action_handler' => 'Action Handler',
    ],

    'types' => [
        'buttons' => 'Buttons',
        'list' => 'List',
    ],

    'action_types' => [
        'text' => 'Text Reply',
        'url' => 'External URL',
        'whatsapp' => 'WhatsApp Number',
        'callback' => 'Callback Handler',
    ],

    'actions' => [
        'add_item' => 'Add Item',
        'export' => 'Export',
        'import' => 'Import',
    ],

    'import' => [
        'file' => 'Import File',
        'mode' => 'Import Mode',
        'skip_duplicates' => 'Skip Duplicates',
        'overwrite_duplicates' => 'Overwrite Duplicates',
        'success' => 'Imported :count menus successfully',
        'skipped' => '(:count duplicate menus skipped)',
        'invalid_json' => 'Invalid JSON file',
        'invalid_structure' => 'Invalid file structure',
    ],

    'default_button_text' => 'Choose from menu',
];
