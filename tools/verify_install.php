#!/usr/bin/env php
<?php
declare(strict_types=1);

use App\Database\Database;
use App\Lib\Config;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui CLI.');
}

require dirname(__DIR__) . '/src/bootstrap.php';

$required = [
    'instansi' => ['kode', 'nama', 'status'],
    'subsistem' => ['instansi_id', 'kode', 'nama'],
    'roles' => ['name', 'display_name'],
    'users' => ['email', 'password', 'role_id', 'instansi_id', 'status'],
    'permissions' => ['key'],
    'permission_role' => ['permission_id', 'role_id'],
    'tarif' => ['kode'],
    'kegiatans' => ['jenis', 'kategori', 'is_active'],
    'kegiatan_instansi' => ['instansi_id', 'kegiatan_id'],
    'pelanggans' => ['instansi_id', 'id_pelanggan', 'nama', 'nomor_meter'],
    'data_kegiatans' => ['instansi_id', 'pelanggan_id', 'kegiatan_id', 'no_ba', 'foto_kwh'],
    'data_types' => ['slug'],
    'data_rows' => ['data_type_id', 'field', 'type'],
    'settings' => ['key', 'value'],
    'schema_version' => ['version'],
    'file_attachments' => ['entity_type', 'stored_path'],
    'audit_logs' => ['action', 'entity_type'],
    'api_tokens' => ['token_hash', 'user_id'],
    'api_rate_limits' => ['token_id', 'window_start'],
    'login_attempts' => ['identifier', 'attempted_at'],
];

$errors = [];
foreach ($required as $table => $columns) {
    $rows = Database::fetchAll('SHOW COLUMNS FROM `' . $table . '`');
    if ($rows === []) {
        $errors[] = "Tabel $table tidak ada.";
        continue;
    }
    $existing = array_column($rows, 'Field');
    foreach ($columns as $column) {
        if (!in_array($column, $existing, true)) {
            $errors[] = "Tabel $table kehilangan kolom $column.";
        }
    }
}

$counts = [
    'roles' => 4,
    'permissions' => 34,
    'kegiatans' => 11,
    'data_types' => 7,
    'data_rows' => 105,
];
foreach ($counts as $table => $minimum) {
    $count = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . $table . '`');
    if ($count < $minimum) {
        $errors[] = "Tabel $table memiliki {$count} baris (dibutuhkan minimal {$minimum}).";
    }
}

if ($errors !== []) {
    fwrite(STDERR, "Verifikasi gagal:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}

echo "Verifikasi instalasi berhasil.\n";
echo "  Roles: " . Database::fetchValue('SELECT COUNT(*) FROM `roles`') . "\n";
echo "  Permissions: " . Database::fetchValue('SELECT COUNT(*) FROM `permissions`') . "\n";
echo "  Kegiatan: " . Database::fetchValue('SELECT COUNT(*) FROM `kegiatans`') . "\n";
echo "  Field kegiatan: " . Database::fetchValue('SELECT COUNT(*) FROM `data_rows` WHERE `data_type_id` = 5') . "\n";
echo "  Field pelanggan: " . Database::fetchValue('SELECT COUNT(*) FROM `data_rows` WHERE `data_type_id` = 4') . "\n";
echo "  Instansi: " . Database::fetchValue('SELECT COUNT(*) FROM `instansi`') . "\n";
echo "  Subsistem: " . Database::fetchValue('SELECT COUNT(*) FROM `subsistem`') . "\n";
