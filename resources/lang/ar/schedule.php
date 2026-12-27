<?php

return [
    'resource_label' => 'الصيانة المجدولة|صيانة مجدولة|الصيانة المجدولة|الصيانة المجدولة|الصيانة المجدولة|الصيانة المجدولة',
    'list' => [
        'headers' => [
            'name' => 'الاسم',
            'status' => 'الحالة',
            'scheduled_at' => 'تاريخ الجدولة',
            'completed_at' => 'تاريخ الإكمال',
            'published_at' => 'تاريخ النشر',
            'created_at' => 'تاريخ الإنشاء',
            'updated_at' => 'تاريخ التحديث',
            'deleted_at' => 'تاريخ الحذف',
        ],
        'published_now' => 'منشورة',
        'filters' => [
            'scheduled' => 'مجدولة (لم تُنشر بعد)',
        ],
        'empty_state' => [
            'heading' => 'الصيانة المجدولة',
            'description' => 'خطِّط لأعمال الصيانة وجدولها.',
        ],
        'actions' => [
            'record_update' => 'تسجيل تحديث',
            'complete' => 'إكمال الصيانة',
        ],
    ],
    'form' => [
        'name_label' => 'الاسم',
        'message_label' => 'الرسالة',
        'scheduled_at_label' => 'تاريخ الجدولة',
        'scheduled_at_helper' => 'وقت بدء نافذة الصيانة.',
        'completed_at_label' => 'تاريخ الإكمال',
        'completed_at_helper' => 'الوقت المتوقع لانتهاء نافذة الصيانة.',
        'published_at_label' => 'تاريخ النشر',
        'published_at_helper' => 'جدولة ظهور الصيانة في صفحة الحالة في تاريخ لاحق، وتبقى مخفية عن الجميع حتى ذلك الحين. اترك الحقل فارغًا للنشر فورًا.',
        'notify_subscribers_label' => 'إشعار المشتركين بهذه الصيانة.',
        'notifications_helper' => 'إرسال بريد إلكتروني إلى المشتركين بشأن هذه الصيانة المجدولة وتحديثاتها.',
        'meta_label' => 'بيانات وصفية',
        'add_component' => [
            'action_label' => 'إضافة مكوّن',
            'header' => 'المكوّنات المتأثرة',
            'component_label' => 'المكوّن',
            'status_label' => 'الحالة أثناء الصيانة',
        ],
    ],
    'add_update' => [
        'new_update_label' => 'تحديث جديد',
        'success_title' => 'تم تسجيل التحديث',
        'success_body' => 'نشرت تحديثًا جديدًا على :name.',
        'form' => [
            'message_label' => 'الرسالة',
            'completed_at_label' => 'تاريخ الإكمال',
        ],
    ],
    'status' => [
        'upcoming' => 'قادمة',
        'in_progress' => 'جارية',
        'complete' => 'مكتملة',
    ],
    'planned_maintenance_header' => 'الصيانة المجدولة',
];
