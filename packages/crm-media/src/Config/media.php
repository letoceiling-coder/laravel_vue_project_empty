<?php

return [
    'route_prefix' => env('CRM_MEDIA_ROUTE_PREFIX', 'api/v1'),

    'route_middleware' => [
        'api',
        'auth:api',
    ],

    'user_model' => env('CRM_MEDIA_USER_MODEL', '\\App\\Models\\User'),

    'disk' => env('CRM_MEDIA_DISK', 'public'),
];
