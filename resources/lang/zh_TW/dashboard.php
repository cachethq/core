<?php

return [
    'system_health' => [
        'empty' => '尚未設定任何元件。',
        'add_component' => '新增元件',
    ],
    'open_incidents' => [
        'heading' => '未結案的事件',
        'headers' => [
            'name' => '名稱',
            'status' => '狀態',
            'occurred_at' => '發生時間',
            'components' => '受影響的元件',
        ],
        'actions' => [
            'create' => '建立事件',
        ],
        'empty_state' => [
            'heading' => '沒有未結案的事件',
            'description' => '一切正常。尚未修復的事件會顯示在這裡。',
        ],
    ],
    'upcoming_maintenance' => [
        'heading' => '維護',
        'headers' => [
            'name' => '名稱',
            'status' => '狀態',
            'scheduled_at' => '排程時間',
        ],
        'actions' => [
            'create' => '排程維護',
        ],
        'empty_state' => [
            'heading' => '沒有排程的維護',
            'description' => '即將開始與進行中的維護時段會顯示在這裡。',
        ],
    ],
];
