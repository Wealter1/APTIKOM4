<?php
/**
 * Application Configuration - Smart Member Directory APTIKOM
 */

return [
    'app_name' => 'Smart Member Directory APTIKOM',
    'env'      => getenv('APP_ENV') ?: 'local',
    'timezone' => 'Asia/Jakarta',
    'base_url' => rtrim(getenv('APP_URL') ?: '', '/'),

    'session' => [
        'name'     => 'APTIKOM_SESSID',
        'lifetime' => 7200,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ],

    'security' => [
        'password_algo'       => defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT,
        'login_max_attempts'  => 5,
        'login_lock_minutes'  => 15,
        'activation_ttl_hours'=> 48,
        'aging_queue_days'    => 3,
        'expiry_warning_days' => 30,
    ],

    'uploads' => [
        'avatar_dir'       => dirname(__DIR__) . '/public/uploads/avatars',
        'avatar_max_bytes' => 2 * 1024 * 1024, // 2 MB
        'avatar_mimes'     => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],
        'sk_dir'           => dirname(__DIR__) . '/storage/private_uploads/sk',
        'sk_max_bytes'     => 5 * 1024 * 1024, // 5 MB
        'sk_mimes'         => [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
        ],
    ],

    'paths' => [
        'root'       => dirname(__DIR__),
        'views'      => dirname(__DIR__) . '/views',
        'logs'       => dirname(__DIR__) . '/storage/logs',
        'excel_seed' => 'd:\\Local\\Documents\\APTIKOM_V2_Contoh_Data_Master.xlsx',
    ],
];
