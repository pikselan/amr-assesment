<?php
declare(strict_types=1);

namespace App\Lib;

use RuntimeException;

/**
 * Memecah file SQL menjadi pernyataan tanpa menjalankan MySQL CLI.
 * Mendukung quote single/double, backtick, dan comment baris maupun blok.
 */
final class SqlFile
{
    private function __construct()
    {
    }

    /**
     * @return array<int,string>
     */
    public static function statements(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('File SQL tidak ditemukan.');
        }
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Tidak dapat membaca file SQL.');
        }
        $length = strlen($sql);
        $buffer = '';
        $statements = [];
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inLineComment) {
                $buffer .= $char;
                if ($char === "\n") {
                    $inLineComment = false;
                }
                continue;
            }
            if ($inBlockComment) {
                $buffer .= $char;
                if ($char === '*' && $next === '/') {
                    $buffer .= $next;
                    $i++;
                    $inBlockComment = false;
                }
                continue;
            }
            if ($inSingle) {
                $buffer .= $char;
                if ($char === '\\') {
                    if ($next !== '') {
                        $buffer .= $next;
                        $i++;
                    }
                    continue;
                }
                if ($char === "'") {
                    if ($next === "'") {
                        $buffer .= $next;
                        $i++;
                        continue;
                    }
                    $inSingle = false;
                }
                continue;
            }
            if ($inDouble) {
                $buffer .= $char;
                if ($char === '\\') {
                    if ($next !== '') {
                        $buffer .= $next;
                        $i++;
                    }
                    continue;
                }
                if ($char === '"') {
                    if ($next === '"') {
                        $buffer .= $next;
                        $i++;
                        continue;
                    }
                    $inDouble = false;
                }
                continue;
            }
            if ($inBacktick) {
                $buffer .= $char;
                if ($char === '`') {
                    if ($next === '`') {
                        $buffer .= $next;
                        $i++;
                        continue;
                    }
                    $inBacktick = false;
                }
                continue;
            }

            if ($char === '-' && $next === '-') {
                $buffer .= $char . $next;
                $i++;
                $inLineComment = true;
                continue;
            }
            if ($char === '#') {
                $buffer .= $char;
                $inLineComment = true;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $buffer .= $char . $next;
                $i++;
                $inBlockComment = true;
                continue;
            }
            if ($char === "'") {
                $inSingle = true;
                $buffer .= $char;
                continue;
            }
            if ($char === '"') {
                $inDouble = true;
                $buffer .= $char;
                continue;
            }
            if ($char === '`') {
                $inBacktick = true;
                $buffer .= $char;
                continue;
            }
            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '' && self::hasSql($statement)) {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }

        $statement = trim($buffer);
        if ($statement !== '' && self::hasSql($statement)) {
            $statements[] = $statement;
        }

        return $statements;
    }

    private static function hasSql(string $statement): bool
    {
        $withoutComments = preg_replace('/^(?:\s*(?:--[^\n]*(?:\n|$)|\/\*.*?\*\/))*/s', '', $statement) ?? $statement;
        return trim($withoutComments) !== '';
    }
}
