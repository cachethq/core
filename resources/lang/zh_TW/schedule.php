<?php

return [
    'resource_label' => '排程|排程',
    'list' => [
        'headers' => [
            'name' => '名稱',
            'status' => '狀態',
            'scheduled_at' => '排程時間',
            'completed_at' => '完成時間',
            'published_at' => '發布時間',
            'created_at' => '建立時間',
            'updated_at' => '更新時間',
            'deleted_at' => '刪除時間',
        ],
        'published_now' => '已發布',
        'filters' => [
            'scheduled' => '已排程（尚未發布）',
        ],
        'empty_state' => [
            'heading' => '排程',
            'description' => '規劃並排程你的維護工作。',
        ],
        'actions' => [
            'record_update' => '記錄更新',
            'complete' => '完成維護',
        ],
    ],
    'form' => [
        'name_label' => '名稱',
        'message_label' => '訊息',
        'scheduled_at_label' => '排程時間',
        'scheduled_at_helper' => '維護時段開始的時間。',
        'completed_at_label' => '完成時間',
        'completed_at_helper' => '維護時段預計結束的時間。',
        'published_at_label' => '發布時間',
        'published_at_helper' => '排程讓維護在未來日期出現在狀態頁面。在此之前對所有人隱藏。留空則立即發布。',
        'notify_subscribers_label' => '通知訂閱者這次維護。',
        'notifications_helper' => '以電子郵件通知訂閱者這次排程維護及其更新。',
        'meta_label' => 'Meta',
        'add_component' => [
            'action_label' => '新增元件',
            'header' => '受影響的元件',
            'component_label' => '元件',
            'status_label' => '維護期間的狀態',
        ],
    ],
    'add_update' => [
        'new_update_label' => '新增更新',
        'success_title' => '更新已記錄',
        'success_body' => '你已為 :name 發布一則新更新。',
        'form' => [
            'message_label' => '訊息',
            'completed_at_label' => '完成時間',
        ],
    ],
    'status' => [
        'upcoming' => '即將開始',
        'in_progress' => '進行中',
        'complete' => '已完成',
    ],
    'planned_maintenance_header' => '計畫維護',
];
