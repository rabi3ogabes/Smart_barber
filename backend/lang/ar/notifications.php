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
];
