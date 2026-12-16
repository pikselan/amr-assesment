#!/usr/bin/env php
<?php
declare(strict_types=1);

use App\Database\Database;
use App\Lib\Config;
use App\Lib\Validator;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui CLI.');
}

require dirname(__DIR__) . '/src/bootstrap.php';

$email = $argv[1] ?? '';
$password = $argv[2] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Email tidak valid.\n");
    exit(2);
}
if ($password === '') {
    fwrite(STDERR, "Password superadmin: ");
    $password = fgets(STDIN);
    if ($password === false) {
        fwrite(STDERR, "\nPassword wajib diisi.\n");
        exit(2);
    }
    $password = trim($password);
}
$validator = Validator::make(
    ['email' => $email, 'name' => explode('@', $email)[0], 'password' => $password],
    ['email' => 'required|email', 'name' => 'required|string|max:150', 'password' => 'required|string|min:8|max:128']
);
if ($validator->fails()) {
    fwrite(STDERR, "Data tidak valid: " . implode(' ', $validator->errors()) . "\n");
    exit(2);
}
$validated = $validator->validated();
$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo = Database::pdo();
$existing = Database::fetchOne('SELECT `id` FROM `users` WHERE `email` = :email', ['email' => $validated['email']]);
if ($existing !== null) {
    Database::execute(
        'UPDATE `users` SET `name` = :name, `password` = :password, `role_id` = 1, `status` = "aktif", `updated_at` = CURRENT_TIMESTAMP WHERE `id` = :id',
        ['name' => $validated['name'], 'password' => $hash, 'id' => $existing['id']]
    );
    echo "Akun superadmin diperbarui: {$validated['email']}\n";
} else {
    Database::insert(
        'INSERT INTO `users` (`role_id`, `instansi_id`, `name`, `email`, `password`, `status`, `created_at`, `updated_at`) VALUES (1, NULL, :name, :email, :password, "aktif", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)',
        ['name' => $validated['name'], 'email' => $validated['email'], 'password' => $hash]
    );
    echo "Akun superadmin dibuat: {$validated['email']}\n";
}
echo "Silakan masuk dengan email dan password tersebut.\n";
