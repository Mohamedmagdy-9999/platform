<?php

return [
    'defaults' => [
        'guard' => 'member',
    ],

    'guards' => [
        // Customers of the platform
        'member' => [
            'driver' => 'session',
            'provider' => 'members',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'members' => [
            'driver' => 'eloquent',
            'model' => App\Models\Member::class,
        ],

        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],
    ],

    'password_timeout' => 10800,
];
