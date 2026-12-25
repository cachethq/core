<?php

return [
    'resource_label' => 'Webhook|Webhooks',
    'event_selection' => [
        'all' => '傳送所有事件',
        'selected' => '只傳送選取的事件',
    ],
    'form' => [
        'url_label' => 'Payload 網址',
        'url_helper' => '事件會以 POST 傳送到這個網址。',
        'secret_label' => '密鑰',
        'secret_helper' => 'Payload 會使用這個密鑰簽署。更多資訊請參閱 *webhook 文件*。',
        'description_label' => '說明',
        'events_to_send_label' => '要傳送的事件',
        'events_label' => '事件',
        'edit_secret_label' => '編輯密鑰',
        'update_secret_label' => '更新密鑰',
    ],
    'attempts' => [
        'heading' => '傳送嘗試',
        'empty_state' => '尚未對這個 webhook 進行任何傳送嘗試。',
    ],
    'list' => [
        'headers' => [
            'url' => 'Payload 網址',
            'success_rate_24h' => '成功率（24 小時）',
        ],
    ],
];
