#!/usr/bin/env php
<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui CLI.');
}

require dirname(__DIR__) . '/src/bootstrap.php';

$controller = new App\Controllers\HealthController();
$checks = $controller->checks();

if ($checks['ok']) {
    echo "AMR Lisna: sehat\n";
    echo "  Database : {$checks['database']['message']}\n";
    echo "  Tabel    : {$checks['tables']['count']} ditemukan\n";
    echo "  Skema    : " . ($checks['schema_version'] ?? 'tidak tercatat') . "\n";
    exit(0);
}

fwrite(STDERR, "AMR Lisna: perlu perhatian\n");
fwrite(STDERR, "  Database : " . ($checks['database']['message'] ?? 'gagal') . "\n");
if (!empty($checks['tables']['missing'])) {
    fwrite(STDERR, "  Tabel hilang: " . implode(', ', $checks['tables']['missing']) . "\n");
}
exit(1);
