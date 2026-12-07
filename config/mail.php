<?php

return [
    'default' => env('MAIL_MAILER', 'smtp'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME', 'smtps'),
            'host' => env('MAIL_HOST', 'smtp.yandex.ru'),
            'port' => env('MAIL_PORT', 465),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 12,
        ],
        'array' => ['transport' => 'array'],
        ...(in_array(env('APP_ENV', 'production'), ['local', 'testing'], true) ? [
            'log' => [
                'transport' => 'log',
                'channel' => 'single',
                'from' => ['address' => 'no-reply@tair.test', 'name' => 'ТАИР.Договоры'],
            ],
        ] : []),
    ],
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS'),
        'name' => env('MAIL_FROM_NAME', 'ТАИР.Договоры'),
    ],
];
