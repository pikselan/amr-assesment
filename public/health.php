<?php
declare(strict_types=1);

use App\Lib\Config;

require dirname(__DIR__) . '/src/bootstrap.php';

$checks = (new App\Controllers\HealthController())->checks();
header('Content-Type: application/json; charset=utf-8');
http_response_code($checks['ok'] ? 200 : 503);
echo json_encode([
    'success' => $checks['ok'],
    'data' => $checks,
    'meta' => ['app' => Config::get('app.name', 'AMR Lisna'), 'version' => APP_VERSION],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
