<?php

return [
    'backend_api_url' => env('BACKEND_API_URL', 'http://127.0.0.1:8001/api'),
    'internal_api_key' => env('SIMDIRA_INTERNAL_API_KEY', 'simdira-internal-key-himadira-2026'),
    'organization_name' => env('SIMDIRA_ORG_NAME', 'HIMADIRA'),
    'organization_full_name' => env('SIMDIRA_ORG_FULL_NAME', 'Himpunan Mahasiswa HIMADIRA'),
    'default_monthly_due' => (int) env('SIMDIRA_MONTHLY_DUE', 10000),

    'google_calendar' => [
        'enabled' => filter_var(env('GOOGLE_CALENDAR_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'calendar_id' => env('GOOGLE_CALENDAR_ID', ''),
        'service_account_json' => env('GOOGLE_CALENDAR_SERVICE_ACCOUNT_JSON', storage_path('app/google-calendar-service-account.json')),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
        'frontend_url' => env('FRONTEND_URL', 'http://127.0.0.1:8000'),
        'api_url' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com',
        'snap_url' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'snap_js_url' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js',
    ],

    'brevo' => [
        'api_key' => env('BREVO_API_KEY', ''),
        'sender_email' => env('BREVO_SENDER_EMAIL', env('MAIL_FROM_ADDRESS', 'no-reply@simdira.local')),
        'sender_name' => env('BREVO_SENDER_NAME', env('MAIL_FROM_NAME', 'SIMDIRA - HIMADIRA')),
        'endpoint' => 'https://api.brevo.com/v3/smtp/email',
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'api_keys' => array_values(array_unique(array_filter(array_map(
            'trim',
            explode(',', (string) env('GEMINI_API_KEYS', env('GEMINI_API_KEY', '')))
        )))),
        'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models',
    ],

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY', ''),
        'model' => env('OPENROUTER_MODEL', 'openrouter/auto'),
        'endpoint' => env('OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
    ],
];
