<?php

return [
    'resource_label' => 'قوالب الحوادث|قالب حادثة|قوالب الحوادث|قوالب الحوادث|قوالب الحوادث|قوالب الحوادث',
    'list' => [
        'headers' => [
            'name' => 'الاسم',
            'slug' => 'المعرّف النصي (Slug)',
            'engine' => 'المحرك',
            'created_at' => 'تاريخ الإنشاء',
            'updated_at' => 'تاريخ التحديث',
            'deleted_at' => 'تاريخ الحذف',
        ],
        'empty_state' => [
            'heading' => 'قوالب الحوادث',
            'description' => 'تُستخدم قوالب الحوادث لإنشاء رسائل حوادث قابلة لإعادة الاستخدام.',
        ],
    ],
    'form' => [
        'name_label' => 'الاسم',
        'slug_label' => 'المعرّف النصي (Slug)',
        'template_label' => 'القالب',
        'engine_label' => 'المحرك',
    ],
    'engine' => [
        'laravel_blade' => 'Laravel Blade',
        'laravel_blade_docs' => 'توثيق Laravel Blade',
        'twig' => 'Twig',
        'twig_docs' => 'توثيق Twig',
    ],
];
