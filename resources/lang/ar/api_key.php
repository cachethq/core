<?php

return [
    'resource_label' => 'مفاتيح API|مفتاح API|مفاتيح API|مفاتيح API|مفاتيح API|مفاتيح API',
    'show_token' => [
        'heading' => 'انسخ رمز API الجديد',
        'description' => 'حفاظًا على أمانك، لن يُعرض الرمز مرة أخرى.',
        'copy_tooltip' => 'تم نسخ الرمز!',
    ],
    'abilities_label' => ':ability :resource',
    'form' => [
        'name_label' => 'اسم الرمز',
        'expires_at_label' => 'تاريخ انتهاء الصلاحية',
        'expires_at_helper' => 'ينتهي عند منتصف الليل. اتركه فارغًا ليبقى الرمز بلا تاريخ انتهاء.',
        'expires_at_validation' => 'يجب أن يكون تاريخ الانتهاء في المستقبل.',
        'abilities_label' => 'الأذونات',
        'abilities_hint' => 'اترك هذا فارغًا لمنح الرمز جميع الأذونات.',
    ],
    'list' => [
        'actions' => [
            'revoke' => 'إبطال',
        ],
        'headers' => [
            'name' => 'اسم الرمز',
            'abilities' => 'الأذونات',
            'created_at' => 'تاريخ الإنشاء',
            'expires_at' => 'تاريخ انتهاء الصلاحية',
            'updated_at' => 'تاريخ التحديث',
        ],
    ],
];
