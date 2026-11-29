<?php

/*
| Default notification wording (salons can override per event, channel and language).
| {{variables}} are filled at send time; see VariableEnricher.
*/
return [
    'open' => 'Open',
    'status' => [
        'approved' => 'approved',
        'rejected' => 'declined',
        'cancelled' => 'cancelled',
        'pending' => 'pending',
    ],
    'booking' => [
        'confirmed' => [
            'title' => 'Booking confirmed',
            'body' => 'See you {{date}} at {{time}} with {{barber_name}} at {{salon_name}}.',
        ],
        'rescheduled' => [
            'title' => 'Booking moved',
            'body' => 'Your booking at {{salon_name}} is now {{date}} at {{time}} with {{barber_name}}.',
        ],
        'cancelled' => [
            'title' => 'Booking cancelled',
            'body' => 'Your booking at {{salon_name}} on {{date}} at {{time}} was cancelled.',
        ],
        'reminder_24h' => [
            'title' => 'See you tomorrow',
            'body' => 'Reminder: {{services}} tomorrow at {{time}} with {{barber_name}}.',
        ],
        'reminder_2h' => [
            'title' => 'See you soon',
            'body' => 'Your appointment at {{salon_name}} is at {{time}}.',
        ],
    ],
    'queue' => [
        'you_are_next' => [
            'title' => 'You’re next',
            'body' => 'You’re at the front of the line at {{salon_name}}. Please stay close.',
        ],
        'called' => [
            'title' => 'It’s your turn',
            'body' => 'Please go to {{barber_name}}.',
        ],
    ],
    'smart' => [
        'rebooking_due' => [
            'title' => 'Time for a fresh cut?',
            'body' => 'You usually come every {{interval_days}} days. Book your next visit at {{salon_name}}.',
        ],
    ],
    'membership' => [
        'expiring' => [
            'title' => 'Membership ending soon',
            'body' => 'Your {{plan_name}} membership ends on {{ends_on}}.',
        ],
    ],
    'loyalty' => [
        'reward_ready' => [
            'title' => 'Your reward is ready',
            'body' => 'You’ve earned a reward with {{program_name}}. Use it on your next visit.',
        ],
    ],
    'pos' => [
        'receipt' => [
            'title' => 'Your receipt',
            'body' => 'Thank you for visiting {{salon_name}}. Receipt {{invoice_number}}: {{total}}.',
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
            'title' => 'New booking',
            'body' => '{{name}}: {{services}} on {{date}} at {{time}}.',
        ],
        'time_off_requested' => [
            'title' => 'Time off requested',
            'body' => '{{barber_name}} asked for time off, {{from}} – {{to}}.',
        ],
        'time_off_decided' => [
            'title' => 'Time off {{status_label}}',
            'body' => 'Your time off {{from}} – {{to}} was {{status_label}}.',
        ],
    ],
    'inventory' => [
        'low_stock' => [
            'title' => 'Low stock: {{product_name}}',
            'body' => '{{product_name}} is down to {{on_hand}} at {{branch_name}} (alert at {{threshold}}).',
        ],
    ],
];
