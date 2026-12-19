<?php

declare(strict_types=1);

return [
    'domains' => [
        'admin' => env('ADMIN_DOMAIN'),
        'api' => env('API_DOMAIN'),
        'frontend' => env('FRONTEND_URL', 'https://kmdhrubo.com'),
        'media' => env('MEDIA_URL'),
    ],

    'features' => [
        'newsletter' => (bool) env('FEATURE_NEWSLETTER', true),
        'comments' => (bool) env('FEATURE_COMMENTS', false),
        'analytics' => (bool) env('ANALYTICS_ENABLED', true),
    ],

    'reading_speed_wpm' => 220,

    'media' => [
        'max_image_dimension' => 12000,
        'variant_widths' => [320, 640, 960, 1280, 1920],
        'quality' => [
            'avif' => 55,
            'webp' => 78,
            'jpg' => 82,
        ],
        'limits' => [
            'image' => 25 * 1024 * 1024,
            'document' => 50 * 1024 * 1024,
            'video' => 250 * 1024 * 1024,
            'audio' => 100 * 1024 * 1024,
        ],
        'allowed_mimes' => [
            'image/jpeg' => 'image',
            'image/png' => 'image',
            'image/webp' => 'image',
            'image/avif' => 'image',
            'image/gif' => 'image',
            'application/pdf' => 'document',
            'video/mp4' => 'video',
            'video/webm' => 'video',
            'audio/mpeg' => 'audio',
            'audio/mp4' => 'audio',
        ],
    ],
];
