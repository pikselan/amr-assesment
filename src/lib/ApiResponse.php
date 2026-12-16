<?php
declare(strict_types=1);

namespace App\Lib;

use App\Http\Response;

final class ApiResponse
{
    private function __construct()
    {
    }

    /**
     * @param mixed $data
     * @param array<string,mixed> $meta
     */
    public static function success(mixed $data = null, array $meta = [], int $status = 200): Response
    {
        return Response::json(['success' => true, 'data' => $data, 'meta' => $meta], $status);
    }

    /**
     * @param mixed $details
     */
    public static function error(string $code, string $message, mixed $details = [], int $status = 400): Response
    {
        return Response::json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
        ], $status);
    }
}
