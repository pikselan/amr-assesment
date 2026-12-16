<?php
declare(strict_types=1);

$router = new App\Http\Router();
$router->add('GET', '/', [App\Controllers\HomeController::class, 'index'], 'home');
$router->add('GET', '/health', [App\Controllers\HealthController::class, 'index'], 'health');
$router->add('GET', '/health.json', [App\Controllers\HealthController::class, 'json'], 'health.json');
$router->add('GET', '/api/v1/health', [App\Controllers\HealthController::class, 'json'], 'api.health');

// Autentikasi
$router->add('GET', '/login', [App\Controllers\AuthController::class, 'show'], 'login');
$router->add('POST', '/login', [App\Controllers\AuthController::class, 'submit'], 'login.submit');
$router->add('POST', '/logout', [App\Controllers\AuthController::class, 'logout'], 'logout');
$router->add('GET', '/instansi', [App\Controllers\AuthController::class, 'choices'], 'instansi.choices');
$router->add('POST', '/instansi/select', [App\Controllers\AuthController::class, 'select'], 'instansi.select');
$router->add('GET', '/home', [App\Controllers\HomeController::class, 'dashboard'], 'home.dashboard');

return $router;
