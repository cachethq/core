<?php

return [
    'resource_label' => '使用者|使用者',
    'profile_information_title' => '個人資料',
    'security_section_title' => '密碼與安全性',
    'list' => [
        'headers' => [
            'name' => '名稱',
            'email' => '電子郵件地址',
            'email_verified_at' => '電子郵件驗證時間',
            'is_admin' => '管理員',
        ],
        'actions' => [
            'verify_email' => '驗證電子郵件',
            'reset_two_factor' => '重設雙重驗證',
            'reset_two_factor_confirmation' => '這會移除該使用者的雙重驗證設定與復原碼。在重新設定之前，他們只需用密碼即可登入。',
            'reset_two_factor_success' => '雙重驗證已重設。',
        ],
    ],
    'form' => [
        'name_label' => '名稱',
        'email_label' => '電子郵件地址',
        'password_label' => '密碼',
        'password_confirmation_label' => '確認密碼',
        'preferred_locale' => '偏好語言',
        'preferred_locale_system_default' => '系統預設',
        'is_admin_label' => '管理員',
    ],
];
