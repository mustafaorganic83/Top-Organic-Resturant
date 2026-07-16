<?php

return [
    'log_channel' => env('INTEGRATIONS_LOG_CHANNEL', 'stack'),

    'whatsapp' => [
        'default' => env('WHATSAPP_PROVIDER', 'log'),
        'providers' => [
            'log' => [],
            'whatsapp_cloud' => [
                'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
                'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
                'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
                'api_version' => env('WHATSAPP_API_VERSION', 'v19.0'),
            ],
        ],
    ],

    'sms' => [
        'default' => env('SMS_PROVIDER', 'log'),
        'providers' => [
            'log' => [],
            'twilio' => [
                'account_sid' => env('TWILIO_ACCOUNT_SID'),
                'auth_token' => env('TWILIO_AUTH_TOKEN'),
                'from' => env('TWILIO_FROM'),
            ],
        ],
    ],

    'payment' => [
        'default' => env('PAYMENT_PROVIDER', 'log'),
        'providers' => [
            'log' => [],
            'zaincash' => [
                'merchant_id' => env('ZAINCASH_MERCHANT_ID'),
                'msisdn' => env('ZAINCASH_MSISDN'),
                'secret' => env('ZAINCASH_SECRET'),
                'environment' => env('ZAINCASH_ENV', 'test'),
            ],
            'stripe' => [
                'secret_key' => env('STRIPE_SECRET_KEY'),
                'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
                'currency' => env('STRIPE_CURRENCY', 'usd'),
            ],
        ],
    ],

    'events' => [
        'order.created' => ['whatsapp.staff'],
        'order.ready' => ['whatsapp.customer', 'sms.customer'],
        'order.out_for_delivery' => ['whatsapp.customer', 'sms.customer'],
        'order.completed' => ['whatsapp.customer'],
        'order.cancelled' => ['whatsapp.customer'],
    ],
];
