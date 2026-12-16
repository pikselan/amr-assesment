<?php
declare(strict_types=1);

$router = new App\Http\Router();
$router->add('GET', '/', [App\Controllers\HomeController::class, 'index'], 'home');
// API v1
$router->add('POST', '/api/v1/auth/login', [App\Controllers\ApiAuthController::class, 'login'], 'api.auth.login');
$router->add('POST', '/api/v1/auth/refresh', [App\Controllers\ApiAuthController::class, 'refresh'], 'api.auth.refresh');
$router->add('POST', '/api/v1/auth/logout', [App\Controllers\ApiAuthController::class, 'logout'], 'api.auth.logout');
$router->add('GET', '/api/v1/auth/me', [App\Controllers\ApiAuthController::class, 'me'], 'api.auth.me');
$router->add('GET', '/api/v1/instances', [App\Controllers\ApiAuthController::class, 'instances'], 'api.instances');
$router->add('GET', '/api/v1/activity-types', [App\Controllers\ApiActivityController::class, 'types'], 'api.activity_types');
$router->add('GET', '/api/v1/staff', [App\Controllers\ApiActivityController::class, 'staff'], 'api.staff');

// Pelanggan
$router->add('GET', '/api/v1/customers', [App\Controllers\ApiCustomerController::class, 'list'], 'api.customers.list');
$router->add('GET', '/api/v1/customers/export', [App\Controllers\ApiCustomerController::class, 'export'], 'api.customers.export');
$router->add('POST', '/api/v1/customers/import', [App\Controllers\ApiCustomerController::class, 'import'], 'api.customers.import');
$router->add('GET', '/api/v1/customers/{id}', [App\Controllers\ApiCustomerController::class, 'show'], 'api.customers.show');
$router->add('POST', '/api/v1/customers', [App\Controllers\ApiCustomerController::class, 'store'], 'api.customers.store');
$router->add('PATCH', '/api/v1/customers/{id}', [App\Controllers\ApiCustomerController::class, 'update'], 'api.customers.update');
$router->add('DELETE', '/api/v1/customers/{id}', [App\Controllers\ApiCustomerController::class, 'destroy'], 'api.customers.destroy');

// Kegiatan
$router->add('GET', '/api/v1/activities', [App\Controllers\ApiActivityController::class, 'list'], 'api.activities.list');
$router->add('GET', '/api/v1/activities/export', [App\Controllers\ApiActivityController::class, 'export'], 'api.activities.export');
$router->add('GET', '/api/v1/activities/{id}', [App\Controllers\ApiActivityController::class, 'show'], 'api.activities.show');
$router->add('POST', '/api/v1/activities', [App\Controllers\ApiActivityController::class, 'store'], 'api.activities.store');
$router->add('PATCH', '/api/v1/activities/{id}', [App\Controllers\ApiActivityController::class, 'update'], 'api.activities.update');
$router->add('DELETE', '/api/v1/activities/{id}', [App\Controllers\ApiActivityController::class, 'destroy'], 'api.activities.destroy');
$router->add('POST', '/api/v1/activities/{id}/photos', [App\Controllers\ApiActivityController::class, 'uploadPhoto'], 'api.activities.photo');
$router->add('GET', '/api/v1/activities/{id}/photos', [App\Controllers\ApiActivityController::class, 'photos'], 'api.activities.photos');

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


// Kegiatan lapangan
$router->add('GET', '/kegiatan', [App\Controllers\KegiatanController::class, 'index'], 'kegiatan.index');
$router->add('GET', '/kegiatan/baru', [App\Controllers\KegiatanController::class, 'create'], 'kegiatan.create');
$router->add('GET', '/kegiatan/export', [App\Controllers\KegiatanController::class, 'export'], 'kegiatan.export');
$router->add('GET', '/kegiatan/{id}', [App\Controllers\KegiatanController::class, 'show'], 'kegiatan.show');
$router->add('GET', '/kegiatan/{id}/edit', [App\Controllers\KegiatanController::class, 'edit'], 'kegiatan.edit');
$router->add('POST', '/kegiatan', [App\Controllers\KegiatanController::class, 'store'], 'kegiatan.store');
$router->add('POST', '/kegiatan/{id}/edit', [App\Controllers\KegiatanController::class, 'update'], 'kegiatan.update');
$router->add('POST', '/kegiatan/{id}/hapus', [App\Controllers\KegiatanController::class, 'destroy'], 'kegiatan.delete');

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
