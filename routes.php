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

// Pelanggan
$router->add('GET', '/pelanggan', [App\Controllers\PelangganController::class, 'index'], 'pelanggan.index');
$router->add('GET', '/pelanggan/baru', [App\Controllers\PelangganController::class, 'create'], 'pelanggan.create');
$router->add('GET', '/pelanggan/import', [App\Controllers\PelangganController::class, 'import'], 'pelanggan.import');
$router->add('POST', '/pelanggan/import', [App\Controllers\PelangganController::class, 'import'], 'pelanggan.import.post');
$router->add('GET', '/pelanggan/export', [App\Controllers\PelangganController::class, 'export'], 'pelanggan.export');
$router->add('GET', '/pelanggan/{id}', [App\Controllers\PelangganController::class, 'show'], 'pelanggan.show');
$router->add('GET', '/pelanggan/{id}/edit', [App\Controllers\PelangganController::class, 'edit'], 'pelanggan.edit');
$router->add('POST', '/pelanggan', [App\Controllers\PelangganController::class, 'store'], 'pelanggan.store');
$router->add('POST', '/pelanggan/{id}/edit', [App\Controllers\PelangganController::class, 'update'], 'pelanggan.update');
$router->add('POST', '/pelanggan/{id}/hapus', [App\Controllers\PelangganController::class, 'destroy'], 'pelanggan.destroy');


// Master instansi/subsistem (dipisahkan dari /instansi = pemilihan instansi user)
$router->add('GET', '/master/instansi', [App\Controllers\InstansiController::class, 'index'], 'master.instansi');
$router->add('GET', '/master/instansi/baru', [App\Controllers\InstansiController::class, 'create'], 'master.instansi.create');
$router->add('POST', '/master/instansi', [App\Controllers\InstansiController::class, 'store'], 'master.instansi.store');
$router->add('GET', '/master/instansi/{id}/edit', [App\Controllers\InstansiController::class, 'edit'], 'master.instansi.edit');
$router->add('POST', '/master/instansi/{id}/edit', [App\Controllers\InstansiController::class, 'update'], 'master.instansi.update');
$router->add('POST', '/master/instansi/{id}/nonaktif', [App\Controllers\InstansiController::class, 'destroy'], 'master.instansi.disable');

$router->add('GET', '/master/subsistem', [App\Controllers\SubsistemController::class, 'index'], 'master.subsistem');
$router->add('GET', '/master/subsistem/baru', [App\Controllers\SubsistemController::class, 'create'], 'master.subsistem.create');
$router->add('POST', '/master/subsistem', [App\Controllers\SubsistemController::class, 'store'], 'master.subsistem.store');
$router->add('GET', '/master/subsistem/{id}/edit', [App\Controllers\SubsistemController::class, 'edit'], 'master.subsistem.edit');
$router->add('POST', '/master/subsistem/{id}/edit', [App\Controllers\SubsistemController::class, 'update'], 'master.subsistem.update');
$router->add('POST', '/master/subsistem/{id}/nonaktif', [App\Controllers\SubsistemController::class, 'destroy'], 'master.subsistem.disable');

// Pengguna
$router->add('GET', '/user', [App\Controllers\UserController::class, 'index'], 'user.index');
$router->add('GET', '/user/baru', [App\Controllers\UserController::class, 'create'], 'user.create');
$router->add('POST', '/user', [App\Controllers\UserController::class, 'store'], 'user.store');
$router->add('GET', '/user/{id}/edit', [App\Controllers\UserController::class, 'edit'], 'user.edit');
$router->add('POST', '/user/{id}/edit', [App\Controllers\UserController::class, 'update'], 'user.update');
$router->add('POST', '/user/{id}/nonaktif', [App\Controllers\UserController::class, 'destroy'], 'user.disable');

return $router;
