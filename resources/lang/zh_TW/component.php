<?php

return [
    'resource_label' => '元件|元件',
    'list' => [
        'headers' => [
            'name' => '名稱',
            'status' => '狀態',
            'order' => '排序',
            'group' => '群組',
            'enabled' => '啟用',
            'created_at' => '建立時間',
            'checked' => '監控中',
            'checked_at' => '檢查時間',
            'updated_at' => '更新時間',
            'deleted_at' => '刪除時間',
        ],
        'empty_state' => [
            'heading' => '元件',
            'description' => '元件代表系統中可能影響狀態頁面狀態的各個部分。',
        ],
        'ungrouped' => '未分組的元件',
    ],
    'attach' => [
        'heading' => '附加元件',
        'placeholder' => '選取元件',
    ],
    'last_updated' => '上次更新 :timestamp',
    'description_label' => '關於 :component',
    'view_details' => '查看詳細資料',
    'form' => [
        'name_label' => '名稱',
        'status_label' => '狀態',
        'description_label' => '說明',
        'component_group_label' => '元件群組',
        'link_label' => '連結',
        'link_helper' => '元件的選填連結。',
        'availability_section_title' => '可用性',
        'enabled_label' => '啟用',
        'checked_label' => '監控',
        'checked_helper' => '定期檢查這個元件並記錄其可用性。',
    ],
    'status' => [
        'operational' => '正常運作',
        'performance_issues' => '效能問題',
        'partial_outage' => '部分中斷',
        'major_outage' => '重大中斷',
        'under_maintenance' => '維護中',
        'unknown' => '未知',
    ],
    'status_source' => [
        'manual' => '手動',
        'monitor' => '監控',
        'import' => '匯入',
        'system' => '系統',
    ],
    'overview' => [
        'operational_components_label' => '正常運作的元件',
        'operational_components_description' => '完全正常運作的元件。',
    ],
    'checks' => [
        'title' => '最近的檢查',
        'empty_state' => [
            'heading' => '尚無檢查',
            'description' => '元件開始受監控後，檢查結果會顯示在這裡。',
        ],
        'headers' => [
            'status' => '狀態',
            'successful' => '成功',
            'response_code' => '回應碼',
            'response_time' => '回應時間',
            'checked_at' => '檢查時間',
        ],
    ],

];
