<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Chat Center Page
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Chat Center',
    'title' => 'Chat Center',
    'conversations' => 'Conversations',
    'search_placeholder' => 'Search conversations...',
    'loading_chats' => 'Loading conversations...',
    'no_conversations' => 'No conversations',
    'loading_messages' => 'Loading messages...',
    'no_messages' => 'No messages. Start the conversation by typing a message.',
    'type_message' => 'Type a message...',
    'sending' => 'Sending...',
    'refresh_messages' => 'Refresh',
    'select_conversation' => 'Select a conversation to view messages',
    'select_conversation_hint' => 'Choose from the list to start following conversations.',

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */
    'search_messages' => 'Search messages',
    'search_in_messages' => 'Search in messages...',
    'no_search_results' => 'No matching results',
    'search_results_count' => '{0} No results|{1} One result|[2,*] :count results',
    'load_older_messages' => 'Load older messages',
    'load_more_chats' => 'Load more conversations',
    'loading' => 'Loading...',
    'filter_all' => 'All',
    'filter_unread' => 'Unread',
    'no_unread_conversations' => 'No unread conversations',

    /*
    |--------------------------------------------------------------------------
    | Connections
    |--------------------------------------------------------------------------
    */
    'connection' => 'Connection',
    'all_connections' => 'All connections',
    'filter_by_connection' => 'Filter by connection',

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    */
    'click_to_view' => 'Click to view',
    'tap_to_view' => 'Tap to view',
    'video' => 'Video',
    'media' => 'Media',
    'loading_media' => 'Loading media...',
    'media_load_failed' => 'Failed to load media',
    'loading_video' => 'Loading video...',
    'video_load_failed' => 'Failed to load video',
    'fullscreen' => 'Fullscreen',
    'sticker' => 'Sticker',
    'photo_album' => 'Photo album',

    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */
    'document' => 'Document',
    'loading_document' => 'Loading document...',
    'document_load_failed' => 'Failed to load document',
    'tap_to_preview' => 'Tap to preview',
    'tap_to_download' => 'Tap to download',

    /*
    |--------------------------------------------------------------------------
    | Audio
    |--------------------------------------------------------------------------
    */
    'audio' => 'Audio',
    'loading_audio' => 'Loading audio...',
    'audio_load_failed' => 'Failed to load audio',
    'tap_to_load' => 'Tap to load',

    /*
    |--------------------------------------------------------------------------
    | Contacts
    |--------------------------------------------------------------------------
    */
    'contact' => 'Contact',
    'birthday' => 'Birthday',
    'phone' => 'Phone',
    'email' => 'Email',
    'address' => 'Address',
    'website' => 'Website',
    'organization' => 'Organization',
    'contact_types' => [
        'home' => 'Home',
        'work' => 'Work',
        'cell' => 'Cell',
        'main' => 'Main',
        'iphone' => 'iPhone',
        'other' => 'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Location
    |--------------------------------------------------------------------------
    */
    'view_on_map' => 'View on map',
    'location' => 'Location',

    /*
    |--------------------------------------------------------------------------
    | Unsupported Messages
    |--------------------------------------------------------------------------
    */
    'unsupported_message' => 'Unsupported content (may be a photo album or poll)',

    /*
    |--------------------------------------------------------------------------
    | Real-time Notifications
    |--------------------------------------------------------------------------
    */
    'new_message' => 'New message',
    'new_message_from' => 'New message from :name',
    'realtime_connected' => 'Connected live',
    'realtime_disconnected' => 'Disconnected',

    /*
    |--------------------------------------------------------------------------
    | Service Window (24-hour messaging window)
    |--------------------------------------------------------------------------
    */
    'service_window_open' => 'Messaging window open',
    'service_window_closed' => 'Messaging window closed',
    'service_window_expires' => 'Expires in :time',
    'service_window_closed_hint' => 'Send an approved template or wait for customer reply to start conversation',
    'template_required' => 'An approved template is required to contact this customer',
    'free_messaging' => 'You can send free text messages',

    /*
    |--------------------------------------------------------------------------
    | Formatting Toolbar
    |--------------------------------------------------------------------------
    */
    'format_bold' => 'Bold (*text*)',
    'format_italic' => 'Italic (_text_)',
    'format_strikethrough' => 'Strikethrough (~text~)',
    'format_monospace' => 'Monospace (```text```)',

    /*
    |--------------------------------------------------------------------------
    | Reactions
    |--------------------------------------------------------------------------
    */
    'add_reaction' => 'Add reaction',
    'reaction_sent' => 'Reaction sent',
    'reaction_failed' => 'Failed to send reaction',
    'reaction_removed' => 'Reaction removed',
    'reaction_outgoing_not_allowed' => 'Reactions can only be added to incoming messages',
    'you' => 'You',
    'user' => 'User',

    /*
    |--------------------------------------------------------------------------
    | Errors
    |--------------------------------------------------------------------------
    */
    'errors' => [
        'send_failed' => 'Failed to send message',
        'connection_lost' => 'Connection lost. Retrying...',
        'service_window_closed' => 'Cannot send text message. 24-hour window closed. Use an approved template.',
        'message_too_long' => 'Message too long',
        'message_max_length' => 'Message cannot exceed :max characters',
    ],

    /*
    |--------------------------------------------------------------------------
    | CTA URL Button Messages
    |--------------------------------------------------------------------------
    */
    'cta_url' => [
        'title' => 'Send Button Message',
        'body_text' => 'Message text',
        'body_text_placeholder' => 'Enter your message...',
        'body_text_hint' => 'Max 1024 characters',
        'button_text' => 'Button text',
        'button_text_placeholder' => 'e.g. View Details',
        'button_text_hint' => 'Max 20 characters',
        'button_url' => 'Button URL',
        'button_url_placeholder' => 'https://example.com',
        'header_text' => 'Header (optional)',
        'header_text_placeholder' => 'Header text...',
        'header_text_hint' => 'Max 60 characters',
        'footer_text' => 'Footer (optional)',
        'footer_text_placeholder' => 'Footer text...',
        'footer_text_hint' => 'Max 60 characters',
        'send' => 'Send',
        'cancel' => 'Cancel',
        'validation_error' => 'Validation Error',
        'required_fields' => 'Message text, button text, and URL are required',
        'body_too_long' => 'Message text cannot exceed 1024 characters',
        'button_text_too_long' => 'Button text cannot exceed 20 characters',
        'invalid_url' => 'Please enter a valid URL',
        'sent_success' => 'Button message sent successfully',
    ],

    /*
    |--------------------------------------------------------------------------
    | Interactive List Messages
    |--------------------------------------------------------------------------
    */
    'list' => [
        'title' => 'Send List Message',
        'body_text' => 'Message text',
        'body_text_placeholder' => 'Enter your message...',
        'body_text_hint' => 'Max 4096 characters',
        'button_text' => 'Button text',
        'button_text_placeholder' => 'e.g. View Options',
        'button_text_hint' => 'Max 20 characters',
        'header_text' => 'Header (optional)',
        'header_text_placeholder' => 'Header text...',
        'header_text_hint' => 'Max 60 characters',
        'footer_text' => 'Footer (optional)',
        'footer_text_placeholder' => 'Footer text...',
        'footer_text_hint' => 'Max 60 characters',
        'sections' => 'Sections',
        'section' => 'Section',
        'section_title' => 'Section title',
        'section_title_placeholder' => 'e.g. Main Options',
        'section_title_hint' => 'Max 24 characters. Required when multiple sections.',
        'add_section' => 'Add section',
        'remove_section' => 'Remove section',
        'rows' => 'Rows',
        'row' => 'Row',
        'row_id' => 'Row ID',
        'row_id_placeholder' => 'unique_id',
        'row_id_hint' => 'Max 200 characters',
        'row_title' => 'Row title',
        'row_title_placeholder' => 'Option name',
        'row_title_hint' => 'Max 24 characters',
        'row_description' => 'Description (optional)',
        'row_description_placeholder' => 'Brief description...',
        'row_description_hint' => 'Max 72 characters',
        'add_row' => 'Add row',
        'remove_row' => 'Remove row',
        'send' => 'Send',
        'cancel' => 'Cancel',
        'validation_error' => 'Validation Error',
        'required_fields' => 'Message text and button text are required',
        'body_too_long' => 'Message text cannot exceed 4096 characters',
        'button_text_too_long' => 'Button text cannot exceed 20 characters',
        'section_title_required' => 'Section title is required when using multiple sections',
        'row_required' => 'At least one row with ID and title is required',
        'max_sections' => 'Maximum 10 sections allowed',
        'max_rows' => 'Maximum 10 rows allowed across all sections',
        'sent_success' => 'List message sent successfully',
    ],

    /*
    |--------------------------------------------------------------------------
    | Interactive Media Carousel Messages
    |--------------------------------------------------------------------------
    */
    'carousel' => [
        'title' => 'Send Carousel Message',
        'body_text' => 'Message text',
        'body_text_placeholder' => 'Enter your message...',
        'body_text_hint' => 'Max 1024 characters',
        'media_type' => 'Media type',
        'media_type_image' => 'Images',
        'media_type_video' => 'Videos',
        'media_type_hint' => 'All cards must use the same media type',
        'cards' => 'cards',
        'card' => 'Card',
        'media_url' => 'Media URL',
        'media_url_placeholder' => 'https://example.com/image.jpg',
        'media_url_hint' => 'Direct link to image or video',
        'card_body' => 'Card text (optional)',
        'card_body_placeholder' => 'Card description...',
        'card_body_hint' => 'Max 160 characters',
        'button_text' => 'Button text',
        'button_text_placeholder' => 'e.g. Shop now',
        'button_text_hint' => 'Max 20 characters',
        'button_url' => 'Button URL',
        'button_url_placeholder' => 'https://example.com',
        'add_card' => 'Add card',
        'remove_card' => 'Remove card',
        'send' => 'Send',
        'cancel' => 'Cancel',
        'validation_error' => 'Validation Error',
        'body_required' => 'Message text is required',
        'body_too_long' => 'Message text cannot exceed 1024 characters',
        'card_required_fields' => 'Each card requires media URL, button text, and button URL',
        'invalid_media_url' => 'Please enter a valid media URL',
        'invalid_button_url' => 'Please enter a valid button URL',
        'button_text_too_long' => 'Button text cannot exceed 20 characters',
        'card_body_too_long' => 'Card text cannot exceed 160 characters',
        'min_cards' => 'Minimum 2 cards required',
        'max_cards' => 'Maximum 10 cards allowed',
        'sent_success' => 'Carousel message sent successfully',
    ],
];
