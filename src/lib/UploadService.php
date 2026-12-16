<?php
declare(strict_types=1);

namespace App\Lib;

use finfo;
use RuntimeException;

final class UploadService
{
    /** @var array<string,mixed> */
    private array $config;

    /**
     * @param array<string,mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? [
            'max_bytes' => 10485760,
            'allowed_types' => ['image/jpeg', 'image/png', 'image/webp'],
        ];
    }

    public function store(UploadedFile $file, string $directory, ?int $entityId = null, ?string $prefix = null): StoredFile
    {
        if (!$file->isValid()) {
            throw new RuntimeException($file->errorMessage());
        }
        $maxBytes = (int) ($this->config['max_bytes'] ?? 10485760);
        if ($file->size <= 0) {
            throw new RuntimeException('File kosong.');
        }
        if ($file->size > $maxBytes) {
            throw new RuntimeException('Ukuran file melebihi batas ' . $this->formatBytes($maxBytes) . '.');
        }

        $mime = $this->detectMime($file->tmpName);
        $allowed = array_map('strtolower', array_map('trim', (array) ($this->config['allowed_types'] ?? ['image/jpeg', 'image/png', 'image/webp'])));
        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Format file tidak diizinkan. Gunakan JPG, PNG, atau WEBP.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        if ($extension === null) {
            throw new RuntimeException('Format file tidak didukung.');
        }

        $dimensions = @getimagesize($file->tmpName);
        if ($dimensions === false) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }
        [$width, $height] = $dimensions;
        if ($width < 1 || $height < 1 || $width > 8192 || $height > 8192) {
            throw new RuntimeException('Dimensi gambar tidak valid.');
        }

        $directory = $this->normalizeDirectory($directory);
        $prefix = $this->normalizePrefix($prefix ?? 'file');
        $identifier = $entityId !== null ? (string) $entityId : 'new';
        $timestamp = date('Ymd_His');
        $random = bin2hex(random_bytes(6));
        $filename = sprintf('%s_%s_%s_%s.%s', $prefix, $identifier, $timestamp, $random, $extension);
        $filename = substr($filename, 0, 240);

        $relative = 'uploads/' . ($directory !== '' ? $directory . '/' : '') . $filename;
        $absoluteDirectory = $this->absoluteUploadPath($directory);
        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
            throw new RuntimeException('Tidak dapat membuat direktori upload.');
        }
        $this->assertInsideUploads($absoluteDirectory);

        $absolute = $absoluteDirectory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file->tmpName, $absolute)) {
            throw new RuntimeException('Tidak dapat menyimpan file. Cek izin direktori uploads/.');
        }
        @chmod($absolute, 0644);

        $checksum = hash_file('sha256', $absolute) ?: '';
        return new StoredFile($relative, $file->name, $mime, $file->size, $checksum, $filename, $extension);
    }

    public function relocate(StoredFile $file, string $newRelativePath): StoredFile
    {
        $newRelativePath = $this->normalizeStoredPath($newRelativePath);
        $newDirectory = dirname($newRelativePath);
        $absoluteDirectory = $this->absoluteUploadPath(substr($newDirectory, strlen('uploads/')));
        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
            throw new RuntimeException('Tidak dapat membuat direktori upload.');
        }
        $absolute = $absoluteDirectory . DIRECTORY_SEPARATOR . basename($newRelativePath);
        $source = $this->absoluteUploadPath(substr($file->storedPath, strlen('uploads/')));
        if (!is_file($source)) {
            throw new RuntimeException('File sumber tidak ditemukan.');
        }
        if (!rename($source, $absolute)) {
            if (!copy($source, $absolute)) {
                throw new RuntimeException('Tidak dapat memindahkan file.');
            }
            unlink($source);
        }
        return new StoredFile($newRelativePath, $file->originalName, $file->mimeType, $file->sizeBytes, $file->checksum, basename($newRelativePath), $file->extension);
    }

    public function delete(StoredFile|string $file): bool
    {
        $path = $file instanceof StoredFile ? $file->storedPath : $file;
        $path = $this->normalizeStoredPath($path);
        $absolute = $this->absoluteUploadPath(substr($path, strlen('uploads/')));
        if (!is_file($absolute)) {
            return false;
        }
        return @unlink($absolute);
    }

    private function normalizeDirectory(string $directory): string
    {
        $directory = str_replace('\\', '/', trim($directory, '/'));
        if ($directory === '') {
            return '';
        }
        if (str_contains($directory, "\0") || preg_match('#(^|/)\.\.(/|$)#', $directory) === 1) {
            throw new RuntimeException('Direktori upload tidak valid.');
        }
        return preg_replace('#/+#', '/', $directory) ?? '';
    }

    private function normalizeStoredPath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, "\0")) {
            throw new RuntimeException('Path file tidak valid.');
        }
        $marker = 'uploads/';
        $position = strpos($path, $marker);
        if ($position === false) {
            $path = $marker . ltrim($path, '/');
        } elseif ($position !== 0) {
            $path = substr($path, $position);
        }
        if (preg_match('#(^|/)\.\.(/|$)#', $path) === 1) {
            throw new RuntimeException('Path file tidak valid.');
        }
        return preg_replace('#/+#', '/', $path) ?? $path;
    }

    private function normalizePrefix(string $prefix): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9_\-]/', '-', $prefix) ?? 'file';
        $prefix = trim($prefix, '-_');
        return $prefix !== '' ? substr($prefix, 0, 40) : 'file';
    }

    private function absoluteUploadPath(string $relativeDirectory): string
    {
        $root = realpath((string) Config::get('paths.uploads', dirname(__DIR__, 2) . '/public/uploads'));
        if ($root === false) {
            throw new RuntimeException('Direktori upload tidak tersedia.');
        }
        $relativeDirectory = ltrim(str_replace('\\', '/', $relativeDirectory), '/');
        if ($relativeDirectory !== '' && preg_match('#(^|/)\.\.(/|$)#', $relativeDirectory) === 1) {
            throw new RuntimeException('Path file berada di luar direktori upload.');
        }
        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relativeDirectory;
    }

    private function assertInsideUploads(string $directory): void
    {
        $root = realpath((string) Config::get('paths.uploads', dirname(__DIR__, 2) . '/public/uploads'));
        $real = realpath($directory);
        if ($root === false || $real === false) {
            throw new RuntimeException('Direktori upload tidak valid.');
        }
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with(rtrim($real, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR, $prefix)) {
            throw new RuntimeException('Path file berada di luar direktori upload.');
        }
    }

    private function detectMime(string $path): string
    {
        if (class_exists(finfo::class)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        throw new RuntimeException('Tidak dapat membaca format file.');
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float) $bytes;
        $index = 0;
        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }
        return round($value, 1) . ' ' . $units[$index];
    }
}
