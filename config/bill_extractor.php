<?php

return [
    // وب‌سرویس پیش‌فرض (gemini, openai, claude, ...)
    'default' => env('BILL_EXTRACTOR_DRIVER', 'gemini'),

    // تنظیمات درایورها
    'drivers' => [
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model'   => env('GEMINI_MODEL', 'gemini-3.8-flash'),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model'   => env('OPENAI_MODEL', 'gpt-4o'),
        ],
        'openrouter' => [
            'api_key' => env('OPENROUTER_API_KEY'),
            'proxy'   => env('OPENROUTER_PROXY'),
            'model'   => env('OPENROUTER_MODEL', 'google/gemini-flash-1.5'),
        ],
    ],
];
