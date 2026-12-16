<?php
declare(strict_types=1);

namespace App\Lib;

final class UploadedFile
{
    public function __construct(
        public readonly string $name,
        public readonly string $tmpName,
        public readonly int $size,
        public readonly int $error,
        public readonly ?string $clientMime = null
    ) {
    }

    public static function fromArray(?array $entry): ?self
    {
        if (!is_array($entry) || !isset($entry['tmp_name']) || $entry['tmp_name'] === '') {
            return null;
        }
        return new self(
            (string) ($entry['name'] ?? ''),
            (string) $entry['tmp_name'],
            (int) ($entry['size'] ?? 0),
            (int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE),
            isset($entry['type']) ? (string) $entry['type'] : null
        );
    }

    public function isValid(): bool
    {
        return $this->error === UPLOAD_ERR_OK;
    }

    public function errorMessage(): string
    {
        return match ($this->error) {
            UPLOAD_ERR_INI_SIZE => 'File melebihi ukuran maksimum pada server.',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi ukuran maksimum pada form.',
            UPLOAD_ERR_PARTIAL => 'File hanya ter-upload sebagian.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload.',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori temporary server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file.',
            UPLOAD_ERR_EXTENSION => 'Ekstensi menghalangi upload.',
            default => 'Upload gagal (kode ' . $this->error . ').',
        };
    }
}
