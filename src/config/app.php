<?php
declare(strict_types=1);

use App\Lib\Env;

return [
    'app' => [
        'name' => Env::get('APP_NAME', 'AMR dan Assesment Lisna'),
        'short_name' => Env::get('APP_SHORT_NAME', 'AMR Lisna'),
        'env' => Env::get('APP_ENV', 'production'),
        'debug' => Env::bool('APP_DEBUG', false),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
        'locale' => Env::get('APP_LOCALE', 'id_ID'),
    ],
    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => Env::int('DB_PORT', 3306),
        'name' => Env::get('DB_NAME', 'amr_lisna'),
        'user' => Env::get('DB_USER', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
        'charset' => Env::get('DB_CHARSET', 'utf8mb4'),
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'public' => dirname(__DIR__) . '/public',
        'uploads' => dirname(__DIR__) . '/public/uploads',
        'logs' => dirname(__DIR__) . '/storage/logs',
    ],
    'session' => [
        'name' => Env::get('SESSION_NAME', 'AMRLISNA_SESS'),
        'lifetime' => Env::int('SESSION_LIFETIME', 7200),
        'cookie_secure' => Env::get('SESSION_COOKIE_SECURE', 'auto'),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ],
    'features' => [
        'api' => Env::bool('FEATURE_API', true),
        'web_fallback' => Env::bool('FEATURE_WEB_FALLBACK', true),
        'gps' => Env::bool('FEATURE_GPS', true),
    ],
];
