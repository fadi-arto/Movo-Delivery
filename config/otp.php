<?php

return [
    'cache_prefix' => env('OTP_CACHE_PREFIX'),
    'ttl_seconds' => (int) env('OTP_TTL_SECONDS'),
    'mock_code' => env('OTP_MOCK_CODE'),
];
