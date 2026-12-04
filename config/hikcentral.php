<?php

return [
    'protocol' => env('HIKCENTRAL_PROTOCOL', 'https'),
    'host' => env('HIKCENTRAL_HOST', '192.168.100.199'),
    'port' => (int) env('HIKCENTRAL_PORT', 443),
    'app_key' => env('HIKCENTRAL_APP_KEY', ''),
    'app_secret' => env('HIKCENTRAL_APP_SECRET', ''),
    'user_id' => env('HIKCENTRAL_USER_ID', ''),
    'domain_id' => env('HIKCENTRAL_DOMAIN_ID', ''),
    'timeout' => (int) env('HIKCENTRAL_TIMEOUT', 20),
    'verify_ssl' => filter_var(env('HIKCENTRAL_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),
    'default_org_index_code' => env('HIKCENTRAL_DEFAULT_ORG', '1'),
];

