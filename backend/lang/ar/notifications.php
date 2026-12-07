<?php

/*
| الصياغة الافتراضية للإشعارات (يمكن للصالون تعديلها لكل حدث وقناة ولغة).
*/
return [
    'open' => 'فتح',
    'status' => [
        'approved' => 'تمت الموافقة عليها',
        'rejected' => 'رُفضت',
        'cancelled' => 'أُلغيت',
        'pending' => 'قيد المراجعة',
    ],
    'booking' => [
        'confirmed' => [
            'title' => 'تم تأكيد الحجز',
            'body' => 'نراك {{date}} الساعة {{time}} مع {{barber_name}} في {{salon_name}}.',
        ],
        'rescheduled' => [
            'title' => 'تم تغيير موعد الحجز',
            'body' => 'أصبح حجزك في {{salon_name}} يوم {{date}} الساعة {{time}} مع {{barber_name}}.',
        ],
        'cancelled' => [
            'title' => 'تم إلغاء الحجز',
            'body' => 'أُلغي حجزك في {{salon_name}} يوم {{date}} الساعة {{time}}.',
        ],
        'reminder_24h' => [
            'title' => 'نراك غداً',
            'body' => 'تذكير: {{services}} غداً الساعة {{time}} مع {{barber_name}}.',
        ],
        'reminder_2h' => [
            'title' => 'نراك قريباً',
            'body' => 'موعدك في {{salon_name}} الساعة {{time}}.',
        ],
    ],
    'queue' => [
        'you_are_next' => [
            'title' => 'أنت التالي',
            'body' => 'أنت في مقدمة الطابور في {{salon_name}}. ابقَ قريباً من فضلك.',
        ],
        'called' => [
            'title' => 'جاء دورك',
            'body' => 'تفضّل إلى {{barber_name}}.',
        ],
    ],
    'smart' => [
        'rebooking_due' => [
            'title' => 'حان وقت قصة جديدة؟',
            'body' => 'تزورنا عادةً كل {{interval_days}} يوماً. احجز زيارتك القادمة في {{salon_name}}.',
        ],
    ],
    'membership' => [
        'expiring' => [
            'title' => 'اشتراكك ينتهي قريباً',
            'body' => 'ينتهي اشتراك {{plan_name}} في {{ends_on}}.',
        ],
    ],
    'nearby' => [
        'welcome' => [
            'title' => '{{title}}',
            'body' => '{{body}}',
        ],
    ],
    'loyalty' => [
        'reward_ready' => [
            'title' => 'مكافأتك جاهزة',
            'body' => 'حصلت على مكافأة من {{program_name}}. استخدمها في زيارتك القادمة.',
        ],
    ],
    'pos' => [
        'receipt' => [
            'title' => 'إيصالك',
            'body' => 'شكراً لزيارتك {{salon_name}}. الإيصال {{invoice_number}}: {{total}}.',
        ],
    ],
    'marketing' => [
        'campaign' => [
            'title' => '{{title}}',
            'body' => '{{body}}',
        ],
    ],
    'staff' => [
        'new_booking' => [
            'title' => 'حجز جديد',
            'body' => '{{name}}: {{services}} يوم {{date}} الساعة {{time}}.',
        ],
        'time_off_requested' => [
            'title' => 'طلب إجازة',
            'body' => 'طلب {{barber_name}} إجازة من {{from}} إلى {{to}}.',
        ],
        'time_off_decided' => [
            'title' => 'طلب الإجازة: {{status_label}}',
            'body' => 'طلب إجازتك من {{from}} إلى {{to}} {{status_label}}.',
        ],
    ],
    'inventory' => [
        'low_stock' => [
            'title' => 'مخزون منخفض: {{product_name}}',
            'body' => 'انخفض {{product_name}} إلى {{on_hand}} في {{branch_name}} (التنبيه عند {{threshold}}).',
        ],
    ],
    'billing' => [
        'invoice_issued' => ['title' => 'فاتورة جديدة {{number}}', 'body' => 'فاتورة سمارت باربر {{number}} بمبلغ {{amount}} مستحقة في {{due_date}}.'],
        'payment_received' => ['title' => 'تم استلام الدفعة', 'body' => 'شكراً لك — استلمنا {{amount}} للفاتورة {{number}}.'],
        'payment_failed' => ['title' => 'لم تتم عملية الدفع', 'body' => 'فشلت عملية دفع الفاتورة {{number}}. حاول مرة أخرى من الإعدادات ← الفوترة.'],
        'payment_overdue' => ['title' => 'الفاتورة {{number}} متأخرة', 'body' => 'الفاتورة {{number}} بمبلغ {{amount}} متأخرة {{days}} أيام. ادفعها ليستمر صالونك في العمل.'],
        'grace_started' => ['title' => 'حسابك في فترة السماح', 'body' => 'الفاتورة {{number}} ما زالت غير مدفوعة. تصبح لوحة التحكم للقراءة فقط في {{date}} ما لم تُدفع.'],
        'suspended' => ['title' => 'اشتراكك موقوف', 'body' => 'لم تُدفع الفاتورة {{number}}. لوحة التحكم للقراءة فقط ولا يمكن للعملاء إجراء حجوزات جديدة حتى تُدفع.'],
        'reactivated' => ['title' => 'اشتراكك فعّال من جديد', 'body' => 'شكراً لك. عاد كل شيء للعمل.'],
        'cancelled' => ['title' => 'انتهى اشتراكك', 'body' => 'انتهى اشتراكك في سمارت باربر. اختر باقة من الإعدادات ← الفوترة للمتابعة.'],
        'trial_ending' => ['title' => 'تنتهي فترتك التجريبية قريباً', 'body' => 'تنتهي فترتك التجريبية المجانية في {{date}}، وتصدر فاتورتك الأولى حينها.'],
        'usage_warning' => ['title' => '{{meter}}: استُخدم {{percent}}٪', 'body' => 'استخدمت {{percent}}٪ من رصيد {{meter}} لهذا الشهر.'],
        'limit_reached' => ['title' => '{{meter}}: بلغت الحد', 'body' => 'بلغت حد {{meter}} في باقتك. رقِّ الباقة أو أضف إضافة للمتابعة. الحجوزات لا تتوقف أبداً.'],
    ],
    'security' => [
        'support_access' => ['title' => 'دخل فريق دعم سمارت باربر', 'body' => 'دخل {{admin}} من دعم سمارت باربر إلى لوحة التحكم باسم {{user}}. السبب: {{reason}}'],
    ],
];
