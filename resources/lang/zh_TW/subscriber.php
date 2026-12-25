<?php

return [
    'resource_label' => '訂閱者|訂閱者',
    'list' => [
        'headers' => [
            'email' => '電子郵件',
            'phone_number' => '電話號碼',
            'slack_webhook_url' => 'Slack webhook 網址',
            'verified_at' => '驗證時間',
            'created_at' => '建立時間',
            'updated_at' => '更新時間',
        ],
        'empty_state' => [
            'heading' => '訂閱者',
            'description' => '訂閱者是訂閱了你的狀態頁面以接收通知的人。',
        ],
        'actions' => [
            'verify_label' => '驗證',
            'resend_verification_label' => '重新傳送驗證信',
        ],
    ],
    'resend_verification' => [
        'success_title' => '驗證信已傳送',
        'success_body' => '新的驗證信已傳送至 :email。',
    ],
    'form' => [
        'email_label' => '電子郵件',
        'verified_at_label' => '驗證時間',
        'meta_label' => 'Meta',
    ],
    'overview' => [
        'total_subscribers_label' => '訂閱者總數',
        'verified_subscribers_description' => ':count 位已驗證',
    ],
    'status_page' => [
        'subscribe' => [
            'title' => '訂閱更新',
            'heading' => '訂閱更新',
            'description' => '每當有事件回報或維護排程時，透過電子郵件收到通知。',
            'consent' => '我們會寄一封確認信給你。你可以隨時取消訂閱。',
            'back' => '返回狀態頁面',
            'button_label' => '訂閱',
            'subscribed_heading' => '請查看你的電子郵件',
            'subscribed_body' => '如果這個電子郵件地址尚未訂閱，你將收到一封附有確認訂閱連結的郵件。',
            'verified_heading' => '訂閱已確認',
            'verified_body' => '你現在將透過電子郵件接收狀態更新。',
            'unsubscribed_heading' => '你已取消訂閱',
            'unsubscribed_body' => '你將不再透過電子郵件接收狀態更新。你可以隨時重新訂閱。',
        ],
        'unsubscribe' => [
            'title' => '取消訂閱',
            'heading' => '要取消訂閱更新嗎？',
            'body' => ':email 將不再接收狀態更新。',
            'button' => '取消訂閱',
            'cancel' => '保留我的訂閱',
        ],
        'email_label' => '電子郵件地址',
        'email_placeholder' => 'you@example.com',
        'subscribe_button' => '訂閱',
    ],
    'mail' => [
        'unsubscribe' => '取消訂閱',
        'new_incident' => [
            'subject' => '新事件：:incident',
            'button' => '查看事件',
        ],
        'incident_updated' => [
            'subject' => '事件已更新：:incident',
            'button' => '查看事件',
        ],
        'new_schedule' => [
            'subject' => '排程維護：:schedule',
            'scheduled_for' => '排程時間',
            'button' => '查看維護',
        ],
        'schedule_updated' => [
            'subject' => '維護已更新：:schedule',
            'updated_at' => '更新時間',
            'button' => '查看維護',
        ],
        'schedule_rescheduled' => [
            'subject' => '維護已重新排程：:schedule',
            'previously' => '原本時間',
            'now' => '現在排程為',
            'button' => '查看維護',
        ],
        'schedule_completed' => [
            'subject' => '維護完成：:schedule',
            'completed_at' => '完成時間',
            'body' => '排程維護已完成，所有受影響的服務現在應該都正常運作。',
            'button' => '查看維護',
        ],
        'verify' => [
            'subject' => '確認你的訂閱',
            'heading' => '確認你的訂閱',
            'body' => '你收到這封郵件，是因為有人訂閱了 :app 的狀態更新。請確認訂閱以開始接收更新。',
            'button' => '確認訂閱',
            'ignore' => '如果你沒有訂閱 :app，可以安心忽略這封郵件。',
        ],
    ],
];
