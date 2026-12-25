<?php

return [
    'resource_label' => 'API 金鑰|API 金鑰',
    'show_token' => [
        'heading' => '複製你的新 API 權杖',
        'description' => '為了你的安全，這個權杖不會再次顯示。',
        'copy_tooltip' => '權杖已複製！',
    ],
    'abilities_label' => ':ability :resource',
    'form' => [
        'name_label' => '權杖名稱',
        'expires_at_label' => '到期時間',
        'expires_at_helper' => '在午夜到期。留空表示沒有到期日。',
        'expires_at_validation' => '到期日必須在未來。',
        'abilities_label' => '權限',
        'abilities_hint' => '留空即給予這個權杖完整權限。',
    ],
    'list' => [
        'actions' => [
            'revoke' => '撤銷',
        ],
        'headers' => [
            'name' => '權杖名稱',
            'abilities' => '權限',
            'created_at' => '建立時間',
            'expires_at' => '到期時間',
            'updated_at' => '更新時間',
        ],
    ],
];
