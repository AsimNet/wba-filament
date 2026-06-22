<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Resource Labels
    |--------------------------------------------------------------------------
    */
    'navigation_label' => 'Templates',
    'model_label' => 'Template',
    'plural_model_label' => 'Templates',

    /*
    |--------------------------------------------------------------------------
    | Section Headers
    |--------------------------------------------------------------------------
    */
    'sections' => [
        'basic_info' => 'Basic Information',
        'template_content' => 'Template Content',
        'template_content_description' => 'Define the message content including header, body, footer and buttons',
        'parameters' => 'Parameters',
        'parameters_description' => 'Assign an identifier and a label to each variable to make it easier to use when sending messages',
        'variable_map' => 'Variable Names',
        'variable_map_description' => 'Give each template variable a friendly name and a sample value. Names are preserved when you re-sync unchanged templates.',
        'example_data' => 'Example Data',
        'meta_info' => 'Meta Information',
        'usage_stats' => 'Usage Statistics',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Labels
    |--------------------------------------------------------------------------
    */
    'fields' => [
        'name' => 'Template Name',
        'meta_template_name' => 'Meta Template Name',
        'meta_template_name_help' => 'Lowercase English letters, numbers and underscores only (e.g. event_invitation)',
        'language' => 'Language',
        'status' => 'Status',
        'category' => 'Category',
        'is_active' => 'Active',
        'components' => 'Components',

        // Parameter format
        'parameter_format' => 'Parameter Format',
        'parameter_format_positional' => 'Positional ({{1}}, {{2}})',
        'parameter_format_named' => 'Named ({{name}}, {{order_id}})',
        'parameter_format_help' => 'Positional format uses {{1}}, {{2}}, etc. Named format uses {{first_name}}, {{order_number}}, etc.',

        // Header fields
        'header_format' => 'Header Type',
        'no_header' => 'No Header',
        'header_text' => 'Text',
        'header_image' => 'Image',
        'header_video' => 'Video',
        'header_document' => 'Document',
        'header_text_content' => 'Header Text',
        'header_text_help' => 'You can use only one variable in the header (e.g. {{1}})',

        // Body fields
        'body' => 'Message Body',
        'body_help' => 'Use {{1}}, {{2}}, etc. for variables. Maximum 1024 characters.',

        // Footer fields
        'footer' => 'Footer',
        'footer_help' => 'Static text shown at the bottom of the message (max 60 characters)',

        // Button fields
        'buttons' => 'Buttons',
        'button_type' => 'Button Type',
        'button_quick_reply' => 'Quick Reply',
        'button_url' => 'URL',
        'button_phone' => 'Phone Number',
        'button_text' => 'Button Text',
        'button_url_value' => 'URL',
        'button_phone_value' => 'Phone Number',

        // Parameters
        'parameters' => 'Parameters',
        'parameters_auto_info' => 'Variables are detected automatically from the message body. Use {{1}}, {{2}}, etc. in the text above.',
        'parameter_name' => 'Identifier',
        'parameter_name_help' => 'Technical identifier for binding to form fields',
        'parameter_label' => 'Label',
        'parameter_label_help' => 'A label shown on the send form',
        'parameter_default_label' => 'Variable :number',
        'placeholder' => 'Original Variable',
        'placeholder_help' => 'The variable as it appears in the Meta template (e.g. {{1}})',
        'default_value' => 'Default Value',
        // Parameter source fields
        'parameter_source' => 'Value Source',
        'parameter_source_dynamic' => 'Dynamic (from record)',
        'parameter_source_fixed' => 'Fixed',
        'fixed_value' => 'Fixed Value',
        'fixed_value_help' => 'The fixed value to use for all messages',
        'model_attribute' => 'Model Attribute',
        'model_attribute_help' => 'The model attribute name to extract the value from',
        'transformer' => 'Transformer',
        'transformer_help' => 'Optional: Transform the value before sending (e.g., date formatting)',
        'transformer_options' => 'Transformer Options',
        'example_data' => 'Example Data',
        'variable' => 'Variable',
        'sample_value' => 'Sample Value',
        // Variable-naming UI (variable_map)
        'variable_map' => 'Variable Names',
        'variable_placeholder' => 'Original Variable',
        'variable_placeholder_help' => 'The variable as it appears in the template (e.g. {{1}} or CODE)',
        'variable_name' => 'Friendly Name',
        'variable_name_help' => 'A readable name shown when sending messages (e.g. First Name)',
        'variable_sample' => 'Sample Value',
        'variable_sample_help' => 'An example value used in previews',
        'synced_at' => 'Last Synced',
        'messages_count' => 'Messages Count',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'quality_score' => 'Quality Rating',
        'quality_updated_at' => 'Last updated: :date',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'sync' => 'Sync templates',
        'sync_description' => 'Fetch approved templates from the selected connection. Friendly variable names on unchanged templates are preserved.',
        'sync_connection' => 'Connection',
        'sync_connection_help' => 'Choose which WhatsApp connection to sync templates from',
        'sync_connection_default' => ':name (default)',
        'sync_no_connection' => 'No active connection found to sync from',
        'preview' => 'Preview Template',
        'test' => 'Test Template',
        'duplicate' => 'Duplicate',
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'add_parameter' => 'Add Parameter',
        'add_button' => 'Add Button',
        'submit_to_meta' => 'Submit to Meta',
        'submit_to_meta_description' => 'This template will be submitted to Meta for review and approval. The review may take from a few minutes to 24 hours.',
        'refresh_quality' => 'Refresh Quality Rating',
    ],

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */
    'filters' => [
        'status' => 'Status',
        'category' => 'Category',
        'language' => 'Language',
        'is_active' => 'Active',
    ],

    /*
    |--------------------------------------------------------------------------
    | Table Headers
    |--------------------------------------------------------------------------
    */
    'table' => [
        'empty' => 'No templates found',
        'empty_description' => 'Sync templates from the configured WhatsApp provider or create a new template',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preview
    |--------------------------------------------------------------------------
    */
    'preview' => [
        'title' => 'Template Preview',
        'body' => 'Message Body',
        'header' => 'Header',
        'footer' => 'Footer',
        'buttons' => 'Buttons',
        'no_content' => 'No content to preview',
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */
    'messages' => [
        'sync_started' => 'Sync started...',
        'sync_completed' => 'Synced :count templates',
        'sync_no_templates' => 'No approved templates found',
        'create_success' => 'Template created successfully',
        'update_success' => 'Template updated successfully',
        'delete_success' => 'Template deleted successfully',
        'submit_success' => 'Template submitted to Meta',
        'submit_success_body' => 'Template status: :status. You will be notified when the template is approved.',
        'submit_failed' => 'Failed to submit template to Meta',
        'quality_refreshed' => 'Quality rating refreshed',
        'quality_refresh_failed' => 'Failed to refresh quality rating',
    ],

    /*
    |--------------------------------------------------------------------------
    | Quality Scores
    |--------------------------------------------------------------------------
    */
    'quality_scores' => [
        'green' => 'High Quality',
        'yellow' => 'Medium Quality',
        'red' => 'Low Quality',
        'unknown' => 'Pending Evaluation',
    ],

    /*
    |--------------------------------------------------------------------------
    | Parameter Transformers
    |--------------------------------------------------------------------------
    */
    'transformers' => [
        'date' => 'Date (Gregorian)',
        'datetime' => 'Date & Time (Gregorian)',
        'time' => 'Time',
        'hijri_date' => 'Date (Hijri)',
        'hijri_datetime' => 'Date & Time (Hijri)',
        'currency' => 'Currency',
        'phone' => 'Phone Number',
        'number' => 'Number',
        'uppercase' => 'Uppercase',
        'lowercase' => 'Lowercase',
    ],
];
