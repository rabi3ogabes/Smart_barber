<?php

return [
    // Root domain. Salons live on {slug}.{domain}; Super Admin on {admin_subdomain}.{domain}.
    'domain' => env('APP_DOMAIN', 'smartbarber.test'),
    'admin_subdomain' => env('APP_ADMIN_SUBDOMAIN', 'admin'),

    'locales' => ['ar', 'en'],
    'default_locale' => 'ar',

    'tokens' => [
        'access_ttl_minutes' => (int) env('ACCESS_TOKEN_TTL', 60),
        'refresh_ttl_days' => (int) env('REFRESH_TOKEN_TTL_DAYS', 60),
        'challenge_ttl_minutes' => 5,
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 5,
        'max_attempts' => 5,
        'max_sends' => 3,
        'send_window_minutes' => 15,
        'resend_after_seconds' => 60,
    ],

    'idempotency' => [
        'ttl_hours' => 24,
        'max_key_length' => 100,
    ],

    // Roles that must use TOTP two-factor authentication.
    'two_factor_required_roles' => ['owner', 'general_manager'],

    // Notifications (ADR-016). Push uses FCM HTTP v1 when a service-account key file is configured;
    // WhatsApp uses the official Cloud API with each salon's own number and token (stored
    // encrypted per salon). The app secret verifies webhook signatures.
    'push' => [
        'fcm' => [
            'project_id' => env('FCM_PROJECT_ID', ''),
            'credentials' => env('FCM_CREDENTIALS', ''),
        ],
    ],
    'whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'fake'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
        'app_secret' => env('WHATSAPP_APP_SECRET', ''),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', ''),
    ],

    // AI Hair Studio (ADR-014). "fake" (returns the photo unchanged) works locally and in tests only;
    // "openai" needs OPENAI_API_KEY. Keys live only on the server.
    'ai' => [
        'image_provider' => env('AI_IMAGE_PROVIDER', 'fake'),
        'openai' => [
            'key' => env('OPENAI_API_KEY'),
            'image_model' => env('OPENAI_IMAGE_MODEL', 'gpt-image-1'),
            'cost_units' => (int) env('OPENAI_IMAGE_COST_UNITS', 1),
        ],
    ],

    // Online payments (ADR-011). "fake" works locally and in tests only; "tap" needs TAP_SECRET_KEY.
    'payments' => [
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        'tap' => ['secret_key' => env('TAP_SECRET_KEY', '')],
    ],
];
