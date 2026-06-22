<?php

return [
    'navigation_label' => 'Working Hours',
    'page_title' => 'Working Hours Settings',

    'sections' => [
        'general' => 'General Settings',
        'schedule' => 'Working Hours Schedule',
        'schedule_description' => 'Set the days and times of operation. Welcome menus will only be sent during these hours.',
        'out_of_hours' => 'Out of Hours',
    ],

    'fields' => [
        'is_enabled' => 'Enable working hours check',
        'is_enabled_help' => 'When enabled, automatic messages will not be sent outside working hours',
        'timezone' => 'Timezone',
        'skip_welcome_outside_hours' => 'Skip welcome message outside hours',
        'skip_welcome_outside_hours_help' => 'Welcome menu will not be sent for new conversations outside working hours',
        'start_time' => 'Start Time',
        'end_time' => 'End Time',
        'send_out_of_hours_message' => 'Send out of hours message',
        'send_out_of_hours_message_help' => 'Send an automatic message when receiving a message outside working hours',
        'out_of_hours_message' => 'Message Text',
        'out_of_hours_message_placeholder' => 'e.g., Thank you for contacting us. We are currently outside working hours. We will respond to you as soon as possible.',
        'welcome_menu_cooldown_hours' => 'Welcome Menu Cooldown',
        'welcome_menu_cooldown_hours_help' => 'Number of hours to wait before sending the welcome menu again to the same number',
        'hours' => 'hours',
    ],

    'days' => [
        'sunday' => 'Sunday',
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
    ],

    'actions' => [
        'save' => 'Save Settings',
    ],

    'notifications' => [
        'saved' => 'Working hours settings saved successfully',
    ],
];
