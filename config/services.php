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

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'help_model' => env('OPENAI_HELP_MODEL', 'gpt-5.2'),
        'timeout' => env('OPENAI_TIMEOUT', 30),
    ],

    'odoo' => [
        'url' => env('ODOO_URL', 'http://localhost:8069'),
        'url_staging' => env('ODOO_URL_STAGGING'),
        'db' => env('ODOO_DB'),
        'db_staging' => env('ODOO_DB_STAGGING'),
        'username' => env('ODOO_USERNAME'),
        'password' => env('ODOO_PASSWORD'),
        'timeout' => env('ODOO_TIMEOUT', 30),
        'ca_cert' => env('ODOO_CA_CERT'),
        'verify_ssl' => env('ODOO_VERIFY_SSL', true),
    ],

    'external_warehouse' => [
        'public_keys' => json_decode(env('EXTERNAL_WAREHOUSE_PUBLIC_KEYS', '{}'), true) ?: [],
        'key_id' => env('EXTERNAL_WAREHOUSE_KEY_ID', 'GMI'),
        'private_key' => env('EXTERNAL_WAREHOUSE_PRIVATE_KEY'),
        'eba_base_url' => env('EXTERNAL_WAREHOUSE_EBA_BASE_URL'),
    ],

];
