<?php

return [
    'resource_label' => 'المكوّنات|مكوّن|المكوّنات|المكوّنات|المكوّنات|المكوّنات',
    'list' => [
        'headers' => [
            'name' => 'الاسم',
            'status' => 'الحالة',
            'order' => 'الترتيب',
            'group' => 'المجموعة',
            'enabled' => 'مفعّل',
            'created_at' => 'تاريخ الإنشاء',
            'checked' => 'مراقَب',
            'checked_at' => 'تاريخ الفحص',
            'updated_at' => 'تاريخ التحديث',
            'deleted_at' => 'تاريخ الحذف',
        ],
        'empty_state' => [
            'heading' => 'المكوّنات',
            'description' => 'تمثل المكوّنات الأجزاء المختلفة من نظامك التي يمكن أن تؤثر في حالة صفحة الحالة الخاصة بك.',
        ],
        'ungrouped' => 'مكوّنات بلا مجموعة',
    ],
    'attach' => [
        'heading' => 'إرفاق المكوّنات',
        'placeholder' => 'اختر المكوّنات',
    ],
    'last_updated' => 'آخر تحديث :timestamp',
    'description_label' => 'حول :component',
    'view_details' => 'عرض التفاصيل',
    'form' => [
        'name_label' => 'الاسم',
        'status_label' => 'الحالة',
        'description_label' => 'الوصف',
        'component_group_label' => 'مجموعة المكوّنات',
        'link_label' => 'الرابط',
        'link_helper' => 'رابط اختياري للمكوّن.',
        'availability_section_title' => 'التوافر',
        'enabled_label' => 'مفعّل',
        'checked_label' => 'المراقبة',
        'checked_helper' => 'فحص هذا المكوّن دوريًا وتسجيل مدى توافره.',
    ],
    'status' => [
        'operational' => 'يعمل',
        'performance_issues' => 'مشكلات في الأداء',
        'partial_outage' => 'انقطاع جزئي',
        'major_outage' => 'انقطاع كبير',
        'under_maintenance' => 'تحت الصيانة',
        'unknown' => 'غير معروف',
    ],
    'status_source' => [
        'manual' => 'يدوي',
        'monitor' => 'المراقبة',
        'import' => 'استيراد',
        'system' => 'النظام',
    ],
    'overview' => [
        'operational_components_label' => 'المكوّنات العاملة',
        'operational_components_description' => 'مكوّنات تعمل بكامل طاقتها.',
    ],
    'checks' => [
        'title' => 'عمليات الفحص الأخيرة',
        'empty_state' => [
            'heading' => 'لا توجد عمليات فحص بعد',
            'description' => 'ستظهر عمليات الفحص هنا بمجرد مراقبة المكوّن.',
        ],
        'headers' => [
            'status' => 'الحالة',
            'successful' => 'ناجح',
            'response_code' => 'رمز الاستجابة',
            'response_time' => 'وقت الاستجابة',
            'checked_at' => 'تاريخ الفحص',
        ],
    ],
];
