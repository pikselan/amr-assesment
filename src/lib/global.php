<?php
declare(strict_types=1);

// Fungsi-fungsi global wrapper di file ini memanggil implementasi di
// App\Lib\Helpers; file tersebut harus dimuat sebelum wrapper didefinisikan.
require_once __DIR__ . '/Helpers.php';

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return \App\Lib\e($value);
    }
}
if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return \App\Lib\h($value);
    }
}
if (!function_exists('slugify')) {
    function slugify(string $value): string
    {
        return \App\Lib\slugify($value);
    }
}
if (!function_exists('format_date')) {
    function format_date(?string $value, string $format = 'Y-m-d'): string
    {
        return \App\Lib\format_date($value, $format);
    }
}
if (!function_exists('format_number')) {
    function format_number(int|float|string|null $value, int $decimals = 0): string
    {
        return \App\Lib\format_number($value, $decimals);
    }
}
if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        \App\Lib\flash($type, $message);
    }
}
if (!function_exists('get_flashes')) {
    function get_flashes(): array
    {
        return \App\Lib\get_flashes();
    }
}
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return \App\Lib\csrf_field();
    }
}
if (!function_exists('current_url')) {
    function current_url(): string
    {
        return \App\Lib\current_url();
    }
}
if (!function_exists('redirect_url')) {
    function redirect_url(string $url): string
    {
        return \App\Lib\redirect_url($url);
    }
}
if (!function_exists('upload_url')) {
    function upload_url(?string $path): string
    {
        return \App\Lib\upload_url($path);
    }
}

if (!function_exists('config_get')) {
    function config_get(string $key, mixed $default = null): mixed
    {
        return \App\Lib\Config::get($key, $default);
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return \App\Lib\Auth::is_logged_in();
    }
}
if (!function_exists('current_user')) {
    /** @return array<string,mixed>|null */
    function current_user(): ?array
    {
        return \App\Lib\Auth::user();
    }
}
if (!function_exists('has_permission')) {
    function has_permission(string $key): bool
    {
        return \App\Lib\Auth::can($key);
    }
}
