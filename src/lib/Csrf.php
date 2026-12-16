<?php
declare(strict_types=1);

namespace App\Lib;

use App\Http\HttpException;

final class Csrf
{
    private function __construct()
    {
    }

    public static function token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(mixed $token): void
    {
        if (!is_string($token) || $token === '' || !hash_equals(self::token(), $token)) {
            throw new HttpException(403, 'CSRF_TOKEN_INVALID', 'Token sesi tidak valid atau sudah kedaluwarsa.');
        }
    }

    public static function regenerate(): string
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }
}
