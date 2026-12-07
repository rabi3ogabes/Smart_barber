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
    'nearby' => [
        'welcome' => [
            'title' => '{{title}}',
            'body' => '{{body}}',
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
    'billing' => [
        'invoice_issued' => ['title' => 'New invoice {{number}}', 'body' => 'Your Smart Barber invoice {{number}} for {{amount}} is due on {{due_date}}.'],
        'payment_received' => ['title' => 'Payment received', 'body' => 'Thank you — we received {{amount}} for invoice {{number}}.'],
        'payment_failed' => ['title' => 'Payment didn’t go through', 'body' => 'The payment for invoice {{number}} failed. Please try again from Settings → Billing.'],
        'payment_overdue' => ['title' => 'Invoice {{number}} is overdue', 'body' => 'Invoice {{number}} for {{amount}} is {{days}} days overdue. Please pay it to keep your salon running.'],
        'grace_started' => ['title' => 'Your account is in its grace period', 'body' => 'Invoice {{number}} is still unpaid. Your dashboard becomes read-only on {{date}} unless it is paid.'],
        'suspended' => ['title' => 'Your subscription is suspended', 'body' => 'Invoice {{number}} wasn’t paid. Your dashboard is read-only and customers can’t make new bookings until it is paid.'],
        'reactivated' => ['title' => 'Your subscription is active again', 'body' => 'Thank you. Everything is back on.'],
        'cancelled' => ['title' => 'Your subscription has ended', 'body' => 'Your Smart Barber subscription ended. Choose a plan in Settings → Billing to continue.'],
        'trial_ending' => ['title' => 'Your trial ends soon', 'body' => 'Your free trial ends on {{date}}. Your first invoice is issued then.'],
        'usage_warning' => ['title' => '{{meter}}: {{percent}}% used', 'body' => 'You have used {{percent}}% of this month’s {{meter}} allowance.'],
        'limit_reached' => ['title' => '{{meter}}: limit reached', 'body' => 'You have reached your plan’s {{meter}} limit. Upgrade or add an add-on to continue. Bookings are never blocked.'],
    ],
    'security' => [
        'support_access' => ['title' => 'Smart Barber support signed in', 'body' => '{{admin}} from Smart Barber support signed in to your dashboard as {{user}}. Reason: {{reason}}'],
    ],
];
