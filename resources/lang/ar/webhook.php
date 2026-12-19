<?php

return [
    'resource_label' => 'Webhooks|Webhook|Webhooks|Webhooks|Webhooks|Webhooks',
    'event_selection' => [
        'all' => 'إرسال جميع الأحداث',
        'selected' => 'إرسال الأحداث المحددة فقط',
    ],
    'form' => [
        'url_label' => 'رابط الحمولة (Payload URL)',
        'url_helper' => 'ستُرسَل الأحداث بطلب POST إلى هذا الرابط.',
        'secret_label' => 'المفتاح السري',
        'secret_helper' => 'سيتم توقيع الحمولة بهذا المفتاح السري. راجع *توثيق Webhooks* لمزيد من المعلومات.',
        'description_label' => 'الوصف',
        'events_to_send_label' => 'الأحداث المراد إرسالها',
        'events_label' => 'الأحداث',
        'edit_secret_label' => 'تعديل المفتاح السري',
        'update_secret_label' => 'تحديث المفتاح السري',
    ],
    'attempts' => [
        'heading' => 'المحاولات',
        'empty_state' => 'لا توجد محاولات إرسال إلى هذا Webhook بعد.',
    ],
    'list' => [
        'headers' => [
            'url' => 'رابط الحمولة (Payload URL)',
            'success_rate_24h' => 'معدل النجاح (24 ساعة)',
        ],
    ],
];
