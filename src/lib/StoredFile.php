<?php
declare(strict_types=1);

namespace App\Lib;

final class StoredFile
{
    public function __construct(
        public readonly string $storedPath,
        public readonly string $originalName,
        public readonly string $mimeType,
        public readonly int $sizeBytes,
        public readonly string $checksum,
        public readonly string $filename,
        public readonly string $extension
    ) {
    }

    public function path(): string
    {
        return $this->storedPath;
    }
}
