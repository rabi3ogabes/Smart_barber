<?php

return [
    // Root domain. Salons live on {slug}.{domain}; Super Admin on {admin_subdomain}.{domain}.
    'domain' => env('APP_DOMAIN', 'smartbarber.test'),
    'admin_subdomain' => env('APP_ADMIN_SUBDOMAIN', 'admin'),
    // Serve the console under /{path} on APP_URL's host instead (e.g. "admin"). Left empty, path mode
    // still turns on by itself when APP_URL is a salon-style subdomain (App\Core\Platform\Support\Console).
    'admin_path' => env('APP_ADMIN_PATH'),
    // CDN in front of the media bucket (allowed in the dashboard's Content-Security-Policy img-src).
    'media_cdn_url' => env('MEDIA_CDN_URL', ''),
    // Log queries at or above this many milliseconds to the slow_queries channel (unset = off).
    'slow_query_ms' => env('SLOW_QUERY_MS'),

    // Uptime-monitor heartbeat pinged after each successful analytics run (every 15 minutes), so a
    // stopped scheduler raises an alert (docs/release/monitoring.md). Empty = no ping.
    'scheduler_heartbeat_url' => env('SCHEDULER_HEARTBEAT_URL'),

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
        // App-store review sign-in (Phase 15): this one phone gets this fixed code and no SMS is
        // sent. Both must be set; off when either is empty. Use a number nobody owns, rotate the
        // code after review and leave it empty outside review windows (docs/release/app-stores.md).
        'review_phone' => env('OTP_REVIEW_PHONE'),
        'review_code' => env('OTP_REVIEW_CODE'),
    ],

    'idempotency' => [
        'ttl_hours' => 24,
        'max_key_length' => 100,
    ],

    // Two-factor authentication is optional by default: anyone can turn it on for their own account.
    // To make it mandatory, list salon roles (e.g. "owner,general_manager") and/or turn it on for
    // Super Admins. Recommended for production once the team is ready (ADR-020).
    'two_factor_required_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('TWO_FACTOR_REQUIRED_ROLES', ''))))),
    'platform_two_factor_required' => (bool) env('PLATFORM_TWO_FACTOR_REQUIRED', false),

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
        // Business assistant (ADR-017): "fake" (tests and local only) or "anthropic" (Claude, needs ANTHROPIC_API_KEY).
        'text_provider' => env('AI_TEXT_PROVIDER', 'fake'),
        'anthropic' => [
            'key' => env('ANTHROPIC_API_KEY'),
            'model' => env('AI_ASSISTANT_MODEL', 'claude-opus-5-5'),
            'max_tokens' => (int) env('AI_ASSISTANT_MAX_TOKENS', 4000),
        ],
    ],

    // SMS (ADR-020): sign-in codes and staff invitations. "log" (local and tests only) or "twilio"
    // (Messages API; a Messaging Service SID is preferred over a single sender number).
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'log'),
        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID', ''),
            'auth_token' => env('TWILIO_AUTH_TOKEN', ''),
            'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID', ''),
            'from' => env('TWILIO_FROM', ''),
        ],
    ],

    // Online payments (ADR-011). "fake" works locally and in tests only; "tap" needs TAP_SECRET_KEY.
    'payments' => [
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        'tap' => ['secret_key' => env('TAP_SECRET_KEY', '')],
    ],
];
