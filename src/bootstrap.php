<?php
declare(strict_types=1);

use App\Lib\Config;
use App\Lib\Env;

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/src/lib/Env.php';

$envFile = APP_ROOT . '/.env';
if (is_file($envFile)) {
    Env::load($envFile);
}

define('APP_ENV', (string) Env::get('APP_ENV', 'production'));
define('APP_DEBUG', Env::bool('APP_DEBUG', false));
define('APP_VERSION', '1.0.0');

date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'Asia/Jakarta'));
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    if ($relative === '' || preg_match('/^[A-Za-z0-9_\\\\]+$/', $relative) !== 1) {
        return;
    }
    $path = APP_ROOT . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
        return;
    }

    // Fallback karena direktori fisik menggunakan nama kecil
    // (misal src/database untuk namespace App\Database): cari segmen direktori
    // dan nama file secara case-insensitive ketika jalur persis tidak ditemukan.
    $parts = explode('/', str_replace('\\', '/', $relative));
    $filename = array_pop($parts);
    $current = APP_ROOT . '/src';
    foreach ($parts as $segment) {
        $entries = is_dir($current) ? scandir($current) : false;
        if ($entries === false) {
            return;
        }
        $match = null;
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (strcasecmp($entry, $segment) === 0) {
                $match = $entry;
                break;
            }
        }
        if ($match === null) {
            return;
        }
        $current = $current . DIRECTORY_SEPARATOR . $match;
    }
    $entries = is_dir($current) ? scandir($current) : false;
    if ($entries === false) {
        return;
    }
    $match = null;
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if (strcasecmp($entry, $filename . '.php') === 0) {
            $match = $entry;
            break;
        }
    }
    if ($match !== null) {
        require $current . DIRECTORY_SEPARATOR . $match;
    }
});

Config::all();

require APP_ROOT . '/src/lib/global.php';

if (PHP_SAPI !== 'cli') {
    $sessionConfig = Config::get('session', []);
    $sessionName = (string) ($sessionConfig['name'] ?? 'AMRLISNA_SESS');
    $lifetime = (int) ($sessionConfig['lifetime'] ?? 7200);
    $secure = $sessionConfig['cookie_secure'] ?? 'auto';
    if ($secure === 'auto') {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? true : false;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', (string) ($sessionConfig['cookie_samesite'] ?? 'Lax'));
    ini_set('session.gc_maxlifetime', (string) $lifetime);

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => (bool) $secure,
        'httponly' => true,
        'samesite' => (string) ($sessionConfig['cookie_samesite'] ?? 'Lax'),
    ]);
    session_start();
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
