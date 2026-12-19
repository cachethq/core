<?php

return [
    'resource_label' => 'المشتركون|مشترك|المشتركون|المشتركون|المشتركون|المشتركون',
    'list' => [
        'headers' => [
            'email' => 'البريد الإلكتروني',
            'phone_number' => 'رقم الهاتف',
            'slack_webhook_url' => 'رابط Slack Webhook',
            'verified_at' => 'تاريخ التحقق',
            'created_at' => 'تاريخ الإنشاء',
            'updated_at' => 'تاريخ التحديث',
        ],
        'empty_state' => [
            'heading' => 'المشتركون',
            'description' => 'المشتركون هم الأشخاص الذين اشتركوا في صفحة الحالة لتلقي الإشعارات.',
        ],
        'actions' => [
            'verify_label' => 'التحقق',
            'resend_verification_label' => 'إعادة إرسال رسالة التحقق',
        ],
    ],
    'resend_verification' => [
        'success_title' => 'تم إرسال رسالة التحقق',
        'success_body' => 'تم إرسال رسالة تحقق جديدة إلى :email.',
    ],
    'form' => [
        'email_label' => 'البريد الإلكتروني',
        'verified_at_label' => 'تاريخ التحقق',
        'meta_label' => 'بيانات وصفية',
    ],
    'overview' => [
        'total_subscribers_label' => 'إجمالي المشتركين',
        'verified_subscribers_description' => 'تم التحقق من :count',
    ],
    'status_page' => [
        'subscribe' => [
            'title' => 'الاشتراك في التحديثات',
            'heading' => 'الاشتراك في التحديثات',
            'description' => 'احصل على بريد إلكتروني كلما أُبلغ عن حوادث أو جُدولت صيانة.',
            'consent' => 'سنرسل إليك رسالة تأكيد. يمكنك إلغاء الاشتراك في أي وقت.',
            'back' => 'العودة إلى صفحة الحالة',
            'button_label' => 'اشتراك',
            'subscribed_heading' => 'تحقق من بريدك الإلكتروني',
            'subscribed_body' => 'إذا لم يكن عنوان البريد الإلكتروني هذا مشتركًا بالفعل، فستتلقى بريدًا إلكترونيًا يحتوي على رابط لتأكيد اشتراكك.',
            'verified_heading' => 'تم تأكيد الاشتراك',
            'verified_body' => 'ستتلقى الآن تحديثات الحالة عبر البريد الإلكتروني.',
            'unsubscribed_heading' => 'لقد تم إلغاء اشتراكك',
            'unsubscribed_body' => 'لن تتلقى بعد الآن تحديثات الحالة عبر البريد الإلكتروني. يمكنك الاشتراك مرة أخرى في أي وقت.',
        ],
        'unsubscribe' => [
            'title' => 'إلغاء الاشتراك',
            'heading' => 'هل تريد إلغاء الاشتراك في التحديثات؟',
            'body' => 'لن يتلقى :email تحديثات الحالة بعد الآن.',
            'button' => 'إلغاء الاشتراك',
            'cancel' => 'الإبقاء على اشتراكي',
        ],
        'email_label' => 'عنوان البريد الإلكتروني',
        'email_placeholder' => 'you@example.com',
        'subscribe_button' => 'اشتراك',
    ],
    'mail' => [
        'unsubscribe' => 'إلغاء الاشتراك',
        'new_incident' => [
            'subject' => 'حادثة جديدة: :incident',
            'button' => 'عرض الحادثة',
        ],
        'incident_updated' => [
            'subject' => 'تم تحديث الحادثة: :incident',
            'button' => 'عرض الحادثة',
        ],
        'new_schedule' => [
            'subject' => 'صيانة مجدولة: :schedule',
            'scheduled_for' => 'الموعد',
            'button' => 'عرض الصيانة',
        ],
        'schedule_updated' => [
            'subject' => 'تحديث على الصيانة: :schedule',
            'updated_at' => 'آخر تحديث',
            'button' => 'عرض الصيانة',
        ],
        'schedule_rescheduled' => [
            'subject' => 'تغيير موعد الصيانة: :schedule',
            'previously' => 'الموعد السابق',
            'now' => 'الموعد الجديد',
            'button' => 'عرض الصيانة',
        ],
        'schedule_completed' => [
            'subject' => 'اكتملت الصيانة: :schedule',
            'completed_at' => 'تاريخ الإكمال',
            'body' => 'اكتملت الصيانة المجدولة، ويُفترض أن تعمل جميع الخدمات المتأثرة الآن بشكل طبيعي.',
            'button' => 'عرض الصيانة',
        ],
        'verify' => [
            'subject' => 'أكِّد اشتراكك',
            'heading' => 'أكِّد اشتراكك',
            'body' => 'تصلك هذه الرسالة لأن شخصًا ما اشترك في تحديثات الحالة من :app. أكِّد اشتراكك لتبدأ في تلقي التحديثات.',
            'button' => 'تأكيد الاشتراك',
            'ignore' => 'إذا لم تشترك في :app، يمكنك تجاهل هذه الرسالة بأمان.',
        ],
    ],
];
