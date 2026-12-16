<?php
declare(strict_types=1);

namespace App\Lib;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function h(mixed $value): string
{
    return e($value);
}

function slugify(string $value): string
{
    $value = preg_replace('/[^\p{L}\p{N}]+/u', '-', $value) ?? '';
    $value = trim($value, '-');
    return strtolower($value);
}

function format_date(?string $value, string $format = 'Y-m-d'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        return (new \DateTimeImmutable($value))->format($format);
    } catch (\Throwable) {
        return $value;
    }
}

function format_number(int|float|string|null $value, int $decimals = 0): string
{
    if ($value === null || $value === '') {
        return '';
    }
    if (!is_numeric($value)) {
        return (string) $value;
    }
    return number_format((float) $value, $decimals, ',', '.');
}

function normalize_phone(?string $value): string
{
    return preg_replace('/\D+/', '', (string) $value) ?? '';
}

function is_valid_phone(?string $value): bool
{
    $digits = normalize_phone($value);
    return $digits !== '' && strlen($digits) >= 10 && strlen($digits) <= 15;
}

function flash(string $type, string $message): void
{
    if (!isset($_SESSION)) {
        $_SESSION = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? $flashes : [];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function current_url(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return (string) $uri;
}

function redirect_url(string $url): string
{
    if ($url === '' || $url[0] === '/') {
        return $url;
    }
    return '/' . ltrim($url, '/');
}

function upload_url(?string $path): string
{
    $path = str_replace('\\', '/', (string) ($path ?? ''));
    if ($path === '') {
        return '';
    }
    if (str_starts_with($path, '/')) {
        return $path;
    }
    if (str_starts_with($path, 'uploads/')) {
        return '/' . $path;
    }
    return '/uploads/' . ltrim($path, '/');
}
