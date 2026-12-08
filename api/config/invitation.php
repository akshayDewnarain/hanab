<?php

return [

    'frontend_url' => env('FRONTEND_URL', env('APP_URL', 'http://localhost')),

    'expires_days' => (int) env('USER_INVITATION_EXPIRES_DAYS', 7),

    'accept_path' => '/invitations/accept',

    'reset_path' => '/reset-password',

    'rate' => [
        'per_minute' => (int) env('USER_INVITATION_PER_MINUTE', 20),
        'per_hour' => (int) env('USER_INVITATION_PER_HOUR', 120),
        'recipient_per_hour' => (int) env('USER_INVITATION_RECIPIENT_PER_HOUR', 8),
    ],

];
