<?php

return [
    'navigation_label' => 'القوائم التفاعلية',
    'model_label' => 'قائمة تفاعلية',
    'plural_model_label' => 'القوائم التفاعلية',

    'sections' => [
        'basic_info' => 'المعلومات الأساسية',
        'menu_items' => 'عناصر القائمة',
    ],

    'fields' => [
        'name' => 'اسم القائمة',
        'name_placeholder' => 'مثال: قائمة الترحيب',
        'type' => 'نوع القائمة',
        'type_help' => 'الأزرار: حتى 3 خيارات. القائمة: حتى 10 خيارات.',
        'body_text' => 'نص الرسالة',
        'body_text_placeholder' => 'نص الرسالة الرئيسي الذي سيظهر للمستخدم',
        'header_text' => 'العنوان',
        'header_text_placeholder' => 'عنوان اختياري (60 حرف كحد أقصى)',
        'footer_text' => 'التذييل',
        'footer_text_placeholder' => 'نص التذييل الاختياري (60 حرف كحد أقصى)',
        'button_text' => 'نص زر القائمة',
        'button_text_placeholder' => 'مثال: اختر من القائمة',
        'button_text_help' => 'النص الذي يظهر على زر فتح القائمة',
        'is_welcome_menu' => 'قائمة الترحيب',
        'is_welcome_menu_help' => 'إرسال هذه القائمة تلقائياً عند بدء محادثة جديدة',
        'is_active' => 'مفعّلة',
        'sort_order' => 'الترتيب',
        'items_count' => 'عدد العناصر',
        'created_at' => 'تاريخ الإنشاء',

        // Menu items
        'item_id' => 'معرّف العنصر',
        'item_title' => 'عنوان العنصر',
        'item_title_placeholder' => 'النص الذي يظهر على الزر',
        'item_description' => 'وصف العنصر',
        'item_description_placeholder' => 'وصف إضافي (للقوائم فقط)',
        'action_type' => 'نوع الإجراء',
        'action_value' => 'قيمة الإجراء',
        'action_value_text_placeholder' => 'الرد النصي الذي سيُرسل عند الضغط',
        'action_value_url_placeholder' => 'https://example.com',
        'action_value_whatsapp_placeholder' => '+966500000000',
        'action_handler' => 'معالج الإجراء',
    ],

    'types' => [
        'buttons' => 'أزرار',
        'list' => 'قائمة',
    ],

    'action_types' => [
        'text' => 'رد نصي',
        'url' => 'رابط خارجي',
        'whatsapp' => 'رقم واتساب',
        'callback' => 'معالج برمجي',
    ],

    'actions' => [
        'add_item' => 'إضافة عنصر',
        'export' => 'تصدير',
        'import' => 'استيراد',
    ],

    'import' => [
        'file' => 'ملف الاستيراد',
        'mode' => 'طريقة الاستيراد',
        'skip_duplicates' => 'تخطي المكرر',
        'overwrite_duplicates' => 'استبدال المكرر',
        'success' => 'تم استيراد :count قائمة بنجاح',
        'skipped' => '(تم تخطي :count قائمة مكررة)',
        'invalid_json' => 'ملف JSON غير صالح',
        'invalid_structure' => 'بنية الملف غير صحيحة',
    ],

    'default_button_text' => 'اختر من القائمة',
];
