<?php

return [
    'api' => [
        'per_minute' => (int) env('RATE_LIMIT_API_PER_MINUTE'),
    ],

    'otp_send' => [
        'per_minute' => (int) env('RATE_LIMIT_OTP_SEND_PER_MINUTE'),
    ],

    'otp_verify' => [
        'per_minute' => (int) env('RATE_LIMIT_OTP_VERIFY_PER_MINUTE'),
    ],

    'auth_login' => [
        'per_minute' => (int) env('RATE_LIMIT_AUTH_LOGIN_PER_MINUTE'),
    ],

    'auth_refresh' => [
        'per_minute' => (int) env('RATE_LIMIT_AUTH_REFRESH_PER_MINUTE'),
    ],
];
