<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    | Disarankan: MAIL_MAILER=failover (coba corporate dulu, lalu gmail, lalu log).
    | Untuk uji coba lokal tanpa kirim sungguhan: MAIL_MAILER=log
    */

    'default' => env('MAIL_MAILER', 'failover'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    */

    'mailers' => [

        // Email corporate (@kyoraku.co.id). Host/port ikut data dari tim IT.
        'corporate' => [
            'transport'    => 'smtp',
            'host'         => env('MAIL_CORP_HOST'),
            'port'         => env('MAIL_CORP_PORT', 587),
            'encryption'   => env('MAIL_CORP_ENCRYPTION', 'tls'),
            'username'     => env('MAIL_CORP_USERNAME'),
            'password'     => env('MAIL_CORP_PASSWORD'),
            'timeout'      => 15,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        // Email biasa (Gmail). Wajib pakai App Password (bukan password login).
        'gmail' => [
            'transport'    => 'smtp',
            'host'         => env('MAIL_GMAIL_HOST', 'smtp.gmail.com'),
            'port'         => env('MAIL_GMAIL_PORT', 587),
            'encryption'   => env('MAIL_GMAIL_ENCRYPTION', 'tls'),
            'username'     => env('MAIL_GMAIL_USERNAME'),
            'password'     => env('MAIL_GMAIL_PASSWORD'),
            'timeout'      => 15,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        // Bawaan Laravel, tetap dipertahankan
        'smtp' => [
            'transport'    => 'smtp',
            'url'          => env('MAIL_URL'),
            'host'         => env('MAIL_HOST', 'smtp.mailgun.org'),
            'port'         => env('MAIL_PORT', 587),
            'encryption'   => env('MAIL_ENCRYPTION', 'tls'),
            'username'     => env('MAIL_USERNAME'),
            'password'     => env('MAIL_PASSWORD'),
            'timeout'      => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'mailgun' => [
            'transport' => 'mailgun',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path'      => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel'   => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        // Urutan percobaan: corporate -> gmail -> log (supaya tidak hilang jika dua-duanya gagal)
        'failover' => [
            'transport' => 'failover',
            'mailers'   => [
                'corporate',
                'gmail',
                'log',
            ],
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers'   => [
                'ses',
                'postmark',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    | Gunakan alamat corporate yang sama dengan MAIL_CORP_USERNAME agar tidak
    | ditolak server dan tidak masuk spam.
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name'    => env('MAIL_FROM_NAME', 'LotDate Mold'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown Mail Settings
    |--------------------------------------------------------------------------
    */

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];