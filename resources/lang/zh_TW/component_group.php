<?php

return [
    'resource_label' => '元件群組|元件群組',
    'incident_count' => ':count 個事件|:count 個事件',
    'visibility' => [
        'expanded' => '一律展開',
        'collapsed' => '一律摺疊',
        'collapsed_unless_incident' => '除非有進行中的事件，否則摺疊',
    ],
    'list' => [
        'headers' => [
            'name' => '名稱',
            'visible' => '顯示',
            'collapsed' => '摺疊',
            'order_column' => '元件群組排序',
            'created_at' => '建立時間',
            'updated_at' => '更新時間',
        ],
        'empty_state' => [
            'heading' => '元件群組',
            'description' => '將相關元件分組。',
        ],
    ],
    'form' => [
        'name_label' => '名稱',
        'visible_label' => '顯示',
        'collapsed_label' => '摺疊',
        'order_column_label' => '元件群組排序',
        'order_direction' => '排序方向',
        'meta_label' => 'Meta',
    ],
];
