<?php
declare(strict_types=1);

namespace App\Exceptions;

use App\Http\HttpException;

/**
 * Ditangkap front controller sebelum HttpException umum: request HTML diarahkan
 * ke /login, sedangkan request JSON/API mengembalikan 401 UNAUTHENTICATED.
 */
final class LoginRequiredException extends HttpException
{
    public function __construct(string $message = 'Silakan masuk untuk mengakses halaman ini.')
    {
        parent::__construct(401, 'UNAUTHENTICATED', $message);
    }
}
