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
];
