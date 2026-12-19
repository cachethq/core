<?php

return [
    'system_health' => [
        'empty' => 'لم تُضف أي مكوّنات بعد.',
        'add_component' => 'إضافة مكوّن',
    ],
    'open_incidents' => [
        'heading' => 'الحوادث المفتوحة',
        'headers' => [
            'name' => 'الاسم',
            'status' => 'الحالة',
            'occurred_at' => 'وقت الحدوث',
            'components' => 'المكوّنات المتأثرة',
        ],
        'actions' => [
            'create' => 'إنشاء حادثة',
        ],
        'empty_state' => [
            'heading' => 'لا توجد حوادث مفتوحة',
            'description' => 'كل شيء على ما يرام. ستظهر هنا الحوادث التي لم تُصلَح بعد.',
        ],
    ],
    'upcoming_maintenance' => [
        'heading' => 'الصيانة',
        'headers' => [
            'name' => 'الاسم',
            'status' => 'الحالة',
            'scheduled_at' => 'الموعد',
        ],
        'actions' => [
            'create' => 'جدولة الصيانة',
        ],
        'empty_state' => [
            'heading' => 'لا توجد صيانة مجدولة',
            'description' => 'ستظهر هنا نوافذ الصيانة القادمة والجارية.',
        ],
    ],
];
