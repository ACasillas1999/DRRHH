<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'whatsapp' => [
        'token'                => env('WABA_TOKEN'),
        'phone_number_id'      => env('WABA_PHONE_NUMBER_ID'),
        'version'              => env('WABA_VERSION', 'v20.0'),
        'default_country_code' => env('WABA_DEFAULT_COUNTRY_CODE', '52'),
        'template_name'        => env('WABA_TEMPLATE_NAME'),
        'template_lang'        => env('WABA_TEMPLATE_LANG', 'es_MX'),
        // 12-21: plantilla propia del aviso de vacaciones por aniversario. Vacía = usa la genérica (template_name)
        'template_vac_aviso'   => env('WABA_TEMPLATE_VAC_AVISO'),
        // 12-22: interruptor del aviso de vacaciones por aniversario. APAGADO por defecto;
        // se activa poniendo VAC_AVISO_ACTIVO=true en el .env del servidor + php artisan config:clear
        'vac_aviso_activo'     => (bool) env('VAC_AVISO_ACTIVO', false),
        'timeout'              => (int) env('WABA_TIMEOUT', 8),
    ],

];
