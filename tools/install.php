#!/usr/bin/env php
<?php
declare(strict_types=1);

use App\Exceptions\ValidationException;
use App\Lib\Config;
use App\Lib\Env;
use App\Lib\Logger;
use App\Lib\SqlFile;
use App\Lib\Validator;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui CLI.');
}

require dirname(__DIR__) . '/src/bootstrap.php';

/**
 * @var array<string,mixed> $options
 */
$options = [
    'host' => null,
    'port' => null,
    'database' => null,
    'user' => null,
    'password' => null,
    'admin-email' => null,
    'admin-password' => null,
    'write-env' => false,
    'no-env' => false,
    'dry-run' => false,
    'force' => false,
];

for ($i = 1; $i < count($argv); $i++) {
    $argument = (string) $argv[$i];
    if (!str_starts_with($argument, '--')) {
        continue;
    }
    $name = substr($argument, 2);
    $value = null;
    if (str_contains($name, '=')) {
        [$name, $value] = explode('=', $name, 2);
    } elseif ($i + 1 < count($argv) && !str_starts_with((string) $argv[$i + 1], '--')) {
        $value = (string) $argv[++$i];
    }
    if (array_key_exists($name, $options)) {
        if ($name === 'write-env' || $name === 'no-env' || $name === 'dry-run' || $name === 'force') {
            $options[$name] = $value === null ? true : filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } else {
            $options[$name] = $value;
        }
    }
}

$host = (string) ($options['host'] ?? Config::get('db.host', '127.0.0.1'));
$port = (int) ($options['port'] ?? Config::get('db.port', 3306));
$database = (string) ($options['database'] ?? Config::get('db.name', 'amr_lisna'));
$user = (string) ($options['user'] ?? Config::get('db.user', 'root'));
$password = (string) ($options['password'] ?? Config::get('db.password', ''));
$adminEmail = $options['admin-email'] !== null ? (string) $options['admin-email'] : null;
$adminPassword = $options['admin-password'] !== null ? (string) $options['admin-password'] : null;
$writeEnv = (bool) $options['write-env'];
$noEnv = (bool) $options['no-env'];
$dryRun = (bool) $options['dry-run'];
$force = (bool) $options['force'];

if ($database === '' || preg_match('/^[A-Za-z0-9_$]+$/', $database) !== 1) {
    fwrite(STDERR, "Nama database tidak valid.\n");
    exit(2);
}
if ($user === '' && !$dryRun) {
    fwrite(STDERR, "User database tidak boleh kosong.\n");
    exit(2);
}

$schemaPath = dirname(__DIR__) . '/db/schema.sql';
$seedPath = dirname(__DIR__) . '/db/seed.sql';
$seedDataPath = dirname(__DIR__) . '/db/seed_data.sql';

$schemaStatements = SqlFile::statements($schemaPath);
$seedStatements = SqlFile::statements($seedPath);
$seedDataStatements = SqlFile::statements($seedDataPath);

echo "AMR dan Assesment Lisna — instalasi\n";
echo "Database : {$database}\n";
echo "Server   : {$host}:{$port}\n";
echo "Schema   : " . count($schemaStatements) . " pernyataan\n";
echo "Seed     : " . count($seedStatements) . " pernyataan\n";
echo "Field    : " . count($seedDataStatements) . " pernyataan\n";

if ($dryRun) {
    echo "Mode     : dry-run (tidak menulis apa pun)\n";
    exit(0);
}

$serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
try {
    $serverPdo = new PDO($serverDsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $exception) {
    fwrite(STDERR, "Tidak dapat terhubung ke server: " . $exception->getMessage() . "\n");
    exit(1);
}

try {
    $serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $database) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database siap.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Tidak dapat membuat database: " . $exception->getMessage() . "\n");
    exit(1);
}

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    fwrite(STDERR, "Tidak dapat terhubung ke database: " . $exception->getMessage() . "\n");
    exit(1);
}

$tableRows = $pdo->query('SHOW TABLES')->fetchAll();
$tableColumn = $tableRows !== [] ? array_key_first($tableRows[0]) : 'Tables_in_' . $database;
$existingTables = array_map('strval', array_column($tableRows, $tableColumn));
if ($existingTables !== [] && !$force) {
    fwrite(STDERR, "Database sudah berisi tabel: " . implode(', ', $existingTables) . "\n");
    fwrite(STDERR, "Jalankan ulang dengan --force untuk memasang ulang (data akan dihapus).\n");
    exit(1);
}

if ($force) {
    $dropOrder = [
        'data_kegiatans', 'file_attachments', 'audit_logs', 'api_rate_limits', 'api_tokens',
        'login_attempts', 'settings', 'schema_version', 'data_rows', 'data_types',
        'pelanggans', 'kegiatan_instansi', 'kegiatans', 'tarif', 'permission_role',
        'permissions', 'user_roles', 'users', 'roles', 'subsistem', 'instansi',
    ];
    foreach ($dropOrder as $table) {
        $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
    }
    echo "Tabel lama dihapus.\n";
}

try {
    foreach ($schemaStatements as $statement) {
        $pdo->exec($statement);
    }
    echo "Skema tabel dibuat.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Gagal membuat skema: " . $exception->getMessage() . "\n");
    exit(1);
}

try {
    foreach ($seedStatements as $statement) {
        $pdo->exec($statement);
    }
    foreach ($seedDataStatements as $statement) {
        $pdo->exec($statement);
    }
    $pdo->exec("INSERT INTO `schema_version` (`version`, `description`) VALUES ('1.0.0', 'Instalasi awal skema konsolidasi') ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `applied_at` = CURRENT_TIMESTAMP");
    echo "Master data dan definisi field disimpan.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Gagal menyimpan seed: " . $exception->getMessage() . "\n");
    exit(1);
}

$adminMessage = 'Tidak ada akun superadmin yang dibuat.';
if ($adminEmail !== null && $adminEmail !== '') {
    $validator = Validator::make(
        ['email' => $adminEmail, 'name' => explode('@', $adminEmail)[0], 'password' => $adminPassword ?? ''],
        ['email' => 'required|email', 'name' => 'required|string|max:150', 'password' => 'required|string|min:8|max:128'],
        ['email' => 'Email superadmin tidak valid.', 'name' => 'Nama superadmin tidak valid.', 'password' => 'Password minimal 8 karakter.']
    );
    if ($validator->fails()) {
        fwrite(STDERR, "Data admin tidak valid: " . implode(' ', $validator->errors()) . "\n");
        exit(1);
    }
    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $statement = $pdo->prepare(
        'INSERT INTO `users` (`role_id`, `instansi_id`, `name`, `email`, `password`, `status`, `created_at`, `updated_at`)
         VALUES (1, NULL, :name, :email, :password, "aktif", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
         ON DUPLICATE KEY UPDATE `password` = VALUES(`password`), `name` = VALUES(`name`), `role_id` = VALUES(`role_id`), `status` = "aktif", `updated_at` = CURRENT_TIMESTAMP'
    );
    $statement->execute(['name' => $validator->validated()['name'], 'email' => $validator->validated()['email'], 'password' => $hash]);
    $adminMessage = "Akun superadmin dibuat/diperbarui: {$adminEmail}";
}

if (!$noEnv) {
    $envPath = dirname(__DIR__) . '/.env';
    $writeEnv = $writeEnv || !file_exists($envPath);
    if ($writeEnv) {
        $contents = "APP_ENV=production\nAPP_DEBUG=0\nAPP_TIMEZONE=Asia/Jakarta\nDB_HOST={$host}\nDB_PORT={$port}\nDB_NAME={$database}\nDB_USER={$user}\nDB_PASSWORD={$password}\nDB_CHARSET=utf8mb4\nSESSION_NAME=AMRLISNA_SESS\n";
        if (@file_put_contents($envPath, $contents, LOCK_EX) !== false) {
            @chmod($envPath, 0600);
            echo "Konfigurasi .env ditulis.\n";
        }
    }
}

echo "Selesai.\n";
echo "  - {$adminMessage}\n";
echo "  - Akses: public/index.php\n";
echo "  - Health: /health (atau public/health.php)\n";
exit(0);
