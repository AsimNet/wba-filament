<?php

return [
    'navigation_label' => 'ساعات العمل',
    'page_title' => 'إعدادات ساعات العمل',

    'sections' => [
        'general' => 'الإعدادات العامة',
        'schedule' => 'جدول ساعات العمل',
        'schedule_description' => 'حدد أيام وأوقات العمل. سيتم إرسال القوائم الترحيبية فقط خلال هذه الأوقات.',
        'out_of_hours' => 'خارج ساعات العمل',
    ],

    'fields' => [
        'is_enabled' => 'تفعيل فحص ساعات العمل',
        'is_enabled_help' => 'عند التفعيل، لن يتم إرسال الرسائل التلقائية خارج ساعات العمل',
        'timezone' => 'المنطقة الزمنية',
        'skip_welcome_outside_hours' => 'تخطي رسالة الترحيب خارج ساعات العمل',
        'skip_welcome_outside_hours_help' => 'لن يتم إرسال قائمة الترحيب للمحادثات الجديدة خارج ساعات العمل',
        'start_time' => 'وقت البداية',
        'end_time' => 'وقت النهاية',
        'send_out_of_hours_message' => 'إرسال رسالة خارج ساعات العمل',
        'send_out_of_hours_message_help' => 'إرسال رسالة تلقائية عند استلام رسالة خارج ساعات العمل',
        'out_of_hours_message' => 'نص الرسالة',
        'out_of_hours_message_placeholder' => 'مثال: شكراً لتواصلك معنا. نحن حالياً خارج ساعات العمل. سنرد عليك في أقرب وقت ممكن.',
        'welcome_menu_cooldown_hours' => 'فترة انتظار قائمة الترحيب',
        'welcome_menu_cooldown_hours_help' => 'عدد الساعات التي يجب انتظارها قبل إرسال قائمة الترحيب مرة أخرى لنفس الرقم',
        'hours' => 'ساعة',
    ],

    'days' => [
        'sunday' => 'الأحد',
        'monday' => 'الإثنين',
        'tuesday' => 'الثلاثاء',
        'wednesday' => 'الأربعاء',
        'thursday' => 'الخميس',
        'friday' => 'الجمعة',
        'saturday' => 'السبت',
    ],

    'actions' => [
        'save' => 'حفظ الإعدادات',
    ],

    'notifications' => [
        'saved' => 'تم حفظ إعدادات ساعات العمل بنجاح',
    ],
];
