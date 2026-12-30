<?php

return [
    'resource_label' => 'المقاييس|مقياس|المقاييس|المقاييس|المقاييس|المقاييس',
    'list' => [
        'headers' => [
            'name' => 'الاسم',
            'suffix' => 'لاحقة',
            'default_value' => 'القيمة الافتراضية',
            'calc_type' => 'نوع المقياس',
            'display_chart' => 'عرض الرسم البياني',
            'places' => 'المنازل العشرية',
            'default_view' => 'طريقة العرض الافتراضية',
            'threshold' => 'العتبة',
            'order' => 'الترتيب',
            'visible' => 'مرئي',
            'points_count' => 'عدد النقاط',
            'created_at' => 'تاريخ الإنشاء',
            'updated_at' => 'تاريخ التحديث',
        ],
        'empty_state' => [
            'heading' => 'المقاييس',
            'description' => 'تُستخدم المقاييس لتتبع وعرض البيانات.',
        ],
    ],
    'form' => [
        'name_label' => 'الاسم',
        'suffix_label' => 'لاحقة',
        'description_label' => 'الوصف',
        'default_view_label' => 'طريقة العرض الافتراضية',
        'default_value_label' => 'القيمة الافتراضية',
        'calc_type_label' => 'نوع المقياس',
        'places_label' => 'المنازل العشرية',
        'threshold_label' => 'العتبة',
        'visible_label' => 'مرئي',
        'display_chart_label' => 'عرض الرسم البياني',
        'show_when_empty_label' => 'الإظهار عند عدم وجود بيانات',
    ],
    'overview' => [
        'metric_points_label' => 'نقاط المقياس',
        'metric_points_description' => 'نقاط المقياس الأخيرة.',
    ],
    'sum_label' => 'المجموع',
    'average_label' => 'المتوسط',
    'description_label' => 'حول :metric',
    'chart_label' => 'الرسم البياني لـ :metric',
    'view_labels' => [
        'last_hour' => 'الساعة الماضية',
        'today' => 'اليوم',
        'week' => 'الأسبوع',
        'month' => 'الشهر',
    ],
];
