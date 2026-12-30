<?php

return [
    'title' => 'Mga Insidente',
    'resource_label' => 'Insidente|Mga Insidente',
    'status' => [
        'investigating' => 'Iniimbestigahan',
        'identified' => 'Natukoy',
        'watching' => 'Binabantayan',
        'fixed' => 'Naayos',
        'reported' => 'Na-ulat',
    ],
    'edit_button' => 'I-edit ang Insidente',
    'new_button' => 'Bagong Insidente',
    'no_incidents_reported' => 'Walang naiulat na insidente.',
    'affected_components_header' => 'Mga Apektadong Komponente',
    'timeline' => [
        'past_incidents_header' => 'Kronolohiya ng mga insidente',
        'recent_incidents_header' => 'Mga Kamakailang Insidente',
        'no_incidents_reported_between' => 'Walang naiulat na insidente mula :from hanggang :to',
        'navigate' => [
            'previous' => 'Nakaraan',
            'today' => 'Ngayon',
            'next' => 'Susunod',
            'timeline' => 'Bumalik sa timeline',
        ],
    ],
    'list' => [
        'headers' => [
            'name' => 'Pangalan',
            'status' => 'Kalagayan',
            'visible' => 'Nakikita',
            'pinned' => 'I-pin sa itaas',
            'occurred_at' => 'Nangyari noong',
            'published_at' => 'Nai-publish noong',
            'notified_subscribers' => 'Naabisuhan ang mga subscriber',
            'created_at' => 'Ginawa noong',
            'updated_at' => 'Na-update noong',
            'deleted_at' => 'Nabura noong',
        ],
        'published_now' => 'Nai-publish',
        'filters' => [
            'scheduled' => 'Naka-iskedyul (hindi pa nai-publish)',
        ],
        'actions' => [
            'record_update' => 'I-record ang Update',
            'view_incident' => 'Tingnan ang Insidente',
        ],
        'empty_state' => [
            'heading' => 'Mga Insidente',
            'description' => 'Ang mga insidente ay ginagamit para ipaalam at subaybayan ang kalagayan ng iyong mga serbisyo.',
        ],
    ],
    'form' => [
        'name_label' => 'Pangalan',
        'status_label' => 'Kalagayan',
        'message_label' => 'Mensahe',
        'occurred_at_label' => 'Nangyari noong',
        'occurred_at_helper' => 'Gagamitin ang timestamp ng paglikha ng insidente kung ito ay iiwanang walang laman.',
        'published_at_label' => 'Nai-publish noong',
        'published_at_helper' => 'I-iskedyul ang insidente na lumitaw sa status page sa hinaharap na petsa. Nakatago ito sa lahat hanggang sa oras na iyon. Iwanang walang laman upang i-publish kaagad.',
        'visible_label' => 'Nakikita',
        'user_label' => 'Gumagamit',
        'user_helper' => 'Ang gumagamit na nag-ulat ng insidente.',
        'notifications_label' => 'Abisuhan ang mga Subscriber?',
        'pin_incident_label' => 'I-pin ang insidente sa itaas ng status page.',
        'guid_label' => 'Incident UUID',
        'add_component' => [
            'action_label' => 'Magdagdag ng Komponent',
            'header' => 'Mga Komponent',
            'component_label' => 'Komponent',
            'status_label' => 'Kalagayan',
        ],
    ],
    'record_update' => [
        'success_title' => 'Na-update ang Insidente :name',
        'success_body' => 'Isang bagong update ng insidente ang naitala.',
        'form' => [
            'message_label' => 'Mensahe',
            'status_label' => 'Kalagayan',
            'user_label' => 'Gumagamit',
            'user_helper' => 'Sino ang nag-ulat ng insidenteng ito.',
        ],
    ],
    'overview' => [
        'open_incidents_label' => 'Mga Bukas na Insidente',
        'open_incidents_description' => 'Mga insidenteng hindi pa naaayos.',
    ],
];
