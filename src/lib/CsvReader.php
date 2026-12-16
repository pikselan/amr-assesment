<?php
declare(strict_types=1);

namespace App\Lib;

use RuntimeException;

final class CsvReader
{
    private function __construct()
    {
    }

    /**
     * @return array{headers:array<int,string>,rows:array<int,array<int,string>>}
     */
    public static function read(string $path, ?string $delimiter = null): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('File CSV tidak ditemukan atau tidak dapat dibaca.');
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka file CSV.');
        }
        try {
            $first = fgets($handle);
            if ($first === false) {
                return ['headers' => [], 'rows' => []];
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? $first;
            $delimiter = $delimiter ?? self::detectDelimiter($first);
            $headers = array_map('trim', str_getcsv($first, $delimiter));
            $rows = [];
            while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($line === [null] || $line === ['']) {
                    continue;
                }
                $rows[] = array_map(static fn (mixed $value): string => $value === null ? '' : (string) $value, $line);
            }
            return ['headers' => $headers, 'rows' => $rows];
        } finally {
            fclose($handle);
        }
    }

    public static function detectDelimiter(string $sample): string
    {
        $candidates = [';' => 0, ',' => 0, "\t" => 0, '|' => 0];
        $length = strlen($sample);
        $inQuotes = false;
        for ($i = 0; $i < $length; $i++) {
            $char = $sample[$i];
            if ($char === '"') {
                if ($inQuotes && ($i + 1 < $length) && $sample[$i + 1] === '"') {
                    $i++;
                    continue;
                }
                $inQuotes = !$inQuotes;
                continue;
            }
            if (!$inQuotes && isset($candidates[$char])) {
                $candidates[$char]++;
            }
        }
        arsort($candidates);
        return (string) array_key_first($candidates);
    }
}
