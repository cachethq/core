<?php

return [
    'resource_label' => '指標|指標',
    'list' => [
        'headers' => [
            'name' => '名稱',
            'suffix' => '後綴',
            'default_value' => '預設值',
            'calc_type' => '指標類型',
            'display_chart' => '顯示圖表',
            'places' => '小數位數',
            'default_view' => '預設檢視',
            'threshold' => '門檻',
            'order' => '排序',
            'visible' => '顯示',
            'points_count' => '資料點數',
            'created_at' => '建立時間',
            'updated_at' => '更新時間',
        ],
        'empty_state' => [
            'heading' => '指標',
            'description' => '指標用於追蹤與顯示資料。',
        ],
    ],
    'form' => [
        'name_label' => '名稱',
        'suffix_label' => '後綴',
        'description_label' => '說明',
        'default_view_label' => '預設檢視',
        'default_value_label' => '預設值',
        'calc_type_label' => '指標類型',
        'places_label' => '小數位數',
        'threshold_label' => '門檻',

        'visible_label' => '顯示',
        'display_chart_label' => '顯示圖表',
        'show_when_empty_label' => '無資料時仍顯示',
    ],
    'overview' => [
        'metric_points_label' => '指標資料點',
        'metric_points_description' => '最近的指標資料點。',
    ],
    'sum_label' => '總和',
    'average_label' => '平均',
    'description_label' => '關於 :metric',
    'chart_label' => ':metric 圖表',
    'view_labels' => [
        'last_hour' => '最近一小時',
        'today' => '今天',
        'week' => '本週',
        'month' => '本月',
    ],
];
