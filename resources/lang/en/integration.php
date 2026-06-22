<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'send_message' => 'Send WhatsApp Message',
        'send_bulk_message' => 'Send WhatsApp Messages',
        'send' => 'Send',
        'send_all' => 'Send to All',
    ],

    /*
    |--------------------------------------------------------------------------
    | Modal
    |--------------------------------------------------------------------------
    */
    'modal' => [
        'heading' => 'Send WhatsApp Message',
        'bulk_heading' => 'Send Bulk WhatsApp Messages',
        'bulk_description' => 'A message will be sent to :count records',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'phone' => 'Phone Number',
        'connection' => 'Connection',
        'template' => 'Template',
        'parameter' => 'Parameter :number',
        'image_url' => 'Image URL',
        'schedule' => 'Schedule Send',
        'scheduled_at' => 'Send At',
        // Header media fields
        'header_file' => 'Header File',
        'header_image' => 'Header Image',
        'header_document' => 'Header Document',
        'header_video' => 'Header Video',
        'header_url' => 'Or enter URL directly',
        'header_url_helper' => 'You can enter a direct URL instead of uploading a file',
        'header_filename' => 'Filename',
        'header_filename_placeholder' => 'document.pdf',
        'header_file_helper' => 'Supported extensions: :extensions - Max size: :max_size',
        'enter_fixed_value' => 'Enter fixed value',
        'value' => 'Value',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sections
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'parameters' => 'Parameters',
        'scheduling' => 'Scheduling',
        'preview' => 'Message Preview',
        'header_media' => 'Header Media',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview' => [
        'select_template' => 'Select a template to see preview',
        'template_not_found' => 'Template not found',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'message_queued' => 'Message queued for sending',
        'send_failed' => 'Failed to send message',
        'no_connection' => 'No WhatsApp connection is available to send from',
        'no_valid_recipients' => 'No valid recipients to send to',
        'bulk_queued' => ':count messages queued for sending',
        'bulk_failed' => 'Failed to send :count messages',
        'bulk_background_queued' => ':count messages scheduled for sending',
        'bulk_background_body' => 'Messages will be processed in the background. You can continue working.',
        'bulk_completed_success' => ':count messages sent successfully',
        'bulk_completed_partial' => ':sent messages sent, :failed failed',
        'bulk_completed_body' => 'Template: :template',
    ],

    /*
    |--------------------------------------------------------------------------
    | Warnings
    |--------------------------------------------------------------------------
    */
    'warnings' => [
        'records_without_phone' => ':count records without phone will be skipped',
    ],

    /*
    |--------------------------------------------------------------------------
    | Info Messages
    |--------------------------------------------------------------------------
    */
    'info' => [
        'bulk_parameters' => 'Parameters will be automatically extracted from each record',
        'parameter_mapping_hint' => 'Values will be automatically extracted from record fields based on parameter names',
    ],

    /*
    |--------------------------------------------------------------------------
    | Table Headers
    |--------------------------------------------------------------------------
    */
    'table' => [
        'parameter' => 'Parameter',
        'mapped_to' => 'Mapped to',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Groups (for parameter mapping)
    |--------------------------------------------------------------------------
    */
    'field_groups' => [
        'wba_parameters' => 'WhatsApp Parameters',
        'model_fields' => 'Record Fields',
    ],

    /*
    |--------------------------------------------------------------------------
    | Placeholders
    |--------------------------------------------------------------------------
    */
    'placeholders' => [
        'select_field' => 'Select field...',
    ],

    /*
    |--------------------------------------------------------------------------
    | Errors
    |--------------------------------------------------------------------------
    */
    'errors' => [
        'no_phone' => 'Phone number not available',
        'invalid_template' => 'Invalid template',
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Labels (for parameter mapping)
    |--------------------------------------------------------------------------
    */
    'models' => [
        'user' => 'User',
        'event' => 'Event',
        'activity' => 'Activity',
        'eventinvitation' => 'Invitation',
    ],

    /*
    |--------------------------------------------------------------------------
    | One-Click Mode (Predefined Configuration)
    |--------------------------------------------------------------------------
    */
    'one_click' => [
        'ready_to_send' => 'Ready to Send',
        'template' => 'Template',
        'recipients' => 'Recipients',
        'preview_sample' => 'Preview (Sample)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Transformers
    |--------------------------------------------------------------------------
    */
    'transformers' => [
        'date' => 'Date',
        'datetime' => 'Date & Time',
        'time' => 'Time',
        'hijri_date' => 'Hijri Date',
        'hijri_datetime' => 'Hijri Date & Time',
        'currency' => 'Currency',
        'phone' => 'Phone',
        'number' => 'Number',
        'uppercase' => 'Uppercase',
        'lowercase' => 'Lowercase',
    ],
];
