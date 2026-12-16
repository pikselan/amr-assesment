<?php
declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends \RuntimeException
{
    /**
     * @param array<string,string> $errors
     */
    public function __construct(public readonly array $errors, string $message = 'Validasi data gagal.')
    {
        parent::__construct($message);
    }
}
