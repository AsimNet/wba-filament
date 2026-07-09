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
        'parameters' => 'Parameters',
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
        'meta_template_name_help' => 'The template name as defined in Meta Business Manager',
        'language' => 'Language',
        'status' => 'Status',
        'category' => 'Category',
        'is_active' => 'Active',
        'components' => 'Components',
        'parameters' => 'Parameters',
        'parameter_name' => 'Parameter Name',
        'placeholder' => 'Placeholder',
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
        'synced_at' => 'Last Synced',
        'messages_count' => 'Messages Count',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
    ],

    /*
    |--------------------------------------------------------------------------
    | Actions
    |--------------------------------------------------------------------------
    */
    'actions' => [
        'sync' => 'Sync from Meta',
        'sync_description' => 'Fetch approved templates from Meta Business API',
        'preview' => 'Preview Template',
        'test' => 'Test Template',
        'duplicate' => 'Duplicate',
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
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
        'empty_description' => 'Sync templates from Meta or create a new template',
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
