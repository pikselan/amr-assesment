<?php
declare(strict_types=1);

namespace App\Lib;

final class Config
{
    /** @var array<string,mixed>|null */
    private static ?array $config = null;

    public static function all(): array
    {
        if (self::$config === null) {
            $path = dirname(__DIR__) . '/config/app.php';
            $config = require $path;
            if (!is_array($config)) {
                throw new \RuntimeException('Konfigurasi aplikasi tidak valid.');
            }
            self::$config = $config;
        }
        return self::$config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
