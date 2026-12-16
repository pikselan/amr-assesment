<?php
declare(strict_types=1);

namespace App\Lib;

use App\Database\Database;
use App\Exceptions\LoginRequiredException;
use App\Http\HttpException;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Autentikasi berbasis sesi untuk aplikasi web.
 *
 * Session hanya menyimpan user_id + pilihan instansi/subsistem; data user,
 * role, dan permission dimuat ulang dari database tiap request sehingga
 * perubahan status akun (misal ditangguhkan) langsung berlaku.
 */
final class Auth
{
    private const SESSION_TIMEOUT = 12 * 60 * 60; // 12 jam absolut
    private const LOGIN_WINDOW = 15 * 60;          // 15 menit untuk pembatasan percobaan
    private const LOGIN_MAX_ATTEMPTS = 5;

    /** @var array<string,mixed>|null */
    private static ?array $user = null;
    private static bool $loaded = false;
    /** @var array<int,string> */
    private static array $permissions = [];
    private static bool $permissionsLoaded = false;

    private function __construct()
    {
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        if (!isset($_SESSION)) {
            return null;
        }

        $userId = $_SESSION['user_id'] ?? null;
        if ($userId === null || $userId === '') {
            return null;
        }
        $userId = (int) $userId;

        $row = Database::fetchOne(
            'SELECT u.*, r.name AS role_name, i.kode AS instansi_kode, i.nama AS instansi_nama
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN instansi i ON i.id = u.instansi_id
             WHERE u.id = :id AND u.status = \'aktif\'
               AND (u.instansi_id IS NULL OR i.status = \'aktif\')',
            [':id' => $userId]
        );

        if ($row === null) {
            self::forgetSession();
            return null;
        }

        self::$user = $row;
        return $row;
    }

    public static function user_id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function is_logged_in(): bool
    {
        return self::user() !== null;
    }

    public static function isSuperadmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role_name'] ?? '') === 'superadmin';
    }

    public static function hasRole(string $role): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        if (($user['role_name'] ?? '') === $role) {
            return true;
        }
        return Database::fetchValue(
            'SELECT COUNT(*) FROM user_roles WHERE user_id = :uid AND role_id = (SELECT id FROM roles WHERE name = :role)',
            [':uid' => (int) $user['id'], ':role' => $role]
        ) > 0;
    }

    /**
     * Membutuhkan login aktif. Untuk request HTML, halaman akan diarahkan ke /login
     * oleh front controller (lihat LoginRequiredException).
     *
     * @return array<string,mixed>
     */
    public static function requireLogin(): array
    {
        $user = self::user();
        if ($user === null) {
            throw new LoginRequiredException();
        }
        self::checkTimeout();
        return $user;
    }

    /**
     * @return array<int,string>
     */
    public static function permissions(): array
    {
        if (self::$permissionsLoaded) {
            return self::$permissions;
        }
        self::$permissionsLoaded = true;

        $user = self::user();
        if ($user === null) {
            return [];
        }

        $roleIds = self::roleIds($user);
        if ($roleIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
        $rows = Database::fetchAll(
            'SELECT DISTINCT p.key
             FROM permissions p
             JOIN permission_role pr ON pr.permission_id = p.id
             WHERE pr.role_id IN (' . $placeholders . ')',
            $roleIds
        );
        self::$permissions = array_map(static fn (array $row): string => (string) ($row['key'] ?? ''), $rows);
        return self::$permissions;
    }

    public static function can(string $key): bool
    {
        if ($key === '') {
            return false;
        }
        if (self::isSuperadmin()) {
            return true;
        }
        return in_array($key, self::permissions(), true);
    }

    public static function canAny(array $keys): bool
    {
        foreach ($keys as $key) {
            if (self::can($key)) {
                return true;
            }
        }
        return false;
    }

    public static function requirePermission(string $key): void
    {
        if (!self::can($key)) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengakses operasi ini.');
        }
    }

    /**
     * @param string|array<int,string> $roles
     */
    public static function requireRole(string|array $roles): array
    {
        $user = self::requireLogin();
        $list = is_array($roles) ? $roles : [$roles];
        foreach ($list as $role) {
            if (self::hasRole($role)) {
                return $user;
            }
        }
        throw new HttpException(403, 'FORBIDDEN', 'Role Anda tidak mengizinkan akses halaman ini.');
    }

    public static function instansiId(): ?int
    {
        if (!isset($_SESSION)) {
            return null;
        }
        $value = $_SESSION['instansi_id'] ?? null;
        if ($value !== null && $value !== '') {
            return (int) $value;
        }
        $user = self::user();
        return $user === null ? null : ((int) ($user['instansi_id'] ?? 0) ?: null);
    }

    public static function subsistemId(): ?int
    {
        if (!isset($_SESSION)) {
            return null;
        }
        $value = $_SESSION['subsistem_id'] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        return (int) $value;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function instansi(): ?array
    {
        $id = self::instansiId();
        if ($id === null) {
            return null;
        }
        return Database::fetchOne(
            'SELECT * FROM instansi WHERE id = :id AND status = \'aktif\'',
            [':id' => $id]
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function subsistem(): ?array
    {
        $id = self::subsistemId();
        if ($id === null) {
            return null;
        }
        $row = Database::fetchOne('SELECT * FROM subsistem WHERE id = :id', [':id' => $id]);
        if ($row === null || ($row['instansi_id'] !== null && (int) $row['instansi_id'] !== self::instansiId())) {
            return null;
        }
        return $row;
    }

    /**
     * Daftar pilihan instansi/subsistem yang tersedia untuk pengguna saat ini.
     *
     * @return array<int,array{instansi:array<string,mixed>,subsistems:array<int,array<string,mixed>>}>
     */
    public static function choices(): array
    {
        $user = self::user();
        if ($user === null) {
            return [];
        }

        if (self::isSuperadmin()) {
            $instansi = Database::fetchAll('SELECT * FROM instansi WHERE status = \'aktif\' ORDER BY urutan, nama');
        } else {
            $instansi = Database::fetchAll('SELECT * FROM instansi WHERE id = :id AND status = \'aktif\'', [':id' => (int) ($user['instansi_id'] ?? 0)]);
        }

        $result = [];
        foreach ($instansi as $row) {
            $subsistems = Database::fetchAll(
                'SELECT * FROM subsistem WHERE instansi_id = :iid AND status = \'aktif\' ORDER BY urutan, nama',
                [':iid' => (int) $row['id']]
            );
            $result[] = ['instansi' => $row, 'subsistems' => $subsistems];
        }
        return $result;
    }

    public static function canAccessInstansi(int $instansiId): bool
    {
        if (self::isSuperadmin()) {
            return true;
        }
        return self::instansiId() === $instansiId;
    }

    public static function requireInstansi(int $instansiId): int
    {
        if (!self::canAccessInstansi($instansiId)) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses instansi ini.');
        }
        return $instansiId;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function subsistemForInstansi(int $instansiId): ?array
    {
        $id = self::subsistemId();
        if ($id === null) {
            return null;
        }
        $row = Database::fetchOne('SELECT * FROM subsistem WHERE id = :id', [':id' => $id]);
        if ($row === null || (int) $row['instansi_id'] !== $instansiId) {
            return null;
        }
        return $row;
    }

    public static function setInstansi(int $instansiId, ?int $subsistemId = null): void
    {
        $instansi = Database::fetchOne('SELECT * FROM instansi WHERE id = :id AND status = \'aktif\'', [':id' => $instansiId]);
        if ($instansi === null) {
            throw new HttpException(404, 'INSTANSI_NOT_FOUND', 'Instansi tidak ditemukan.');
        }
        if (!self::isSuperadmin() && self::instansiId() !== $instansiId) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat memilih instansi ini.');
        }
        if ($subsistemId !== null) {
            $sub = Database::fetchOne('SELECT * FROM subsistem WHERE id = :id AND instansi_id = :iid', [':id' => $subsistemId, ':iid' => $instansiId]);
            if ($sub === null) {
                throw new HttpException(400, 'SUBSISTEM_INVALID', 'Subsistem tidak milik instansi yang dipilih.');
            }
            $_SESSION['subsistem_id'] = (int) $subsistemId;
        } else {
            unset($_SESSION['subsistem_id']);
        }
        $_SESSION['instansi_id'] = $instansiId;
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function login(array $user, ?int $instansiId = null, ?int $subsistemId = null): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['login_at'] = (new DateTimeImmutable('now'))->format(DATE_ATOM);
        $_SESSION['login_ip'] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        self::$user = $user;
        self::$loaded = true;
        self::$permissions = [];
        self::$permissionsLoaded = false;

        Csrf::regenerate();

        if ($instansiId !== null) {
            self::setInstansi($instansiId, $subsistemId);
        }
    }

    public static function logout(): void
    {
        self::forgetSession();
        // Rotasi ID sesi membatasi session fixation; data sesi tetap ada
        // agar flash pesan logout dapat ditampilkan pada halaman berikutnya.
        if (session_id() !== '') {
            session_regenerate_id(true);
        }
        unset($_SESSION['csrf_token']);
    }

    private static function forgetSession(): void
    {
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        foreach (['user_id', 'instansi_id', 'subsistem_id', 'login_at', 'login_ip'] as $key) {
            unset($_SESSION[$key]);
        }
        self::$user = null;
        self::$loaded = false;
        self::$permissions = [];
        self::$permissionsLoaded = false;
    }

    private static function checkTimeout(): void
    {
        $loginAt = $_SESSION['login_at'] ?? null;
        if (!is_string($loginAt) || $loginAt === '') {
            return;
        }
        try {
            $time = new DateTimeImmutable($loginAt, new DateTimeZone(date_default_timezone_get()));
        } catch (Throwable) {
            return;
        }
        if ($time->getTimestamp() + self::SESSION_TIMEOUT < time()) {
            self::forgetSession();
            throw new LoginRequiredException('Sesi Anda telah kedaluwarsa. Silakan masuk kembali.');
        }
    }

    /**
     * Percobaan login. Tidak mengeluarkan exception untuk kegagalan validasi;
     * kembalikan array agar controller bisa menentukan pesan/redirect.
     *
     * @return array{ok:bool,user:?array<string,mixed>,message:string,locked:bool}
     */
    public static function attempt(string $email, string $password, string $ip): array
    {
        $identifier = strtolower(trim($email));
        if ($identifier === '') {
            return ['ok' => false, 'user' => null, 'message' => 'Email dan kata sandi wajib diisi.', 'locked' => false];
        }
        if (self::isLockedOut($identifier, $ip)) {
            return ['ok' => false, 'user' => null, 'message' => 'Terlalu banyak percobaan login. Coba lagi beberapa menit lagi.', 'locked' => true];
        }

        $user = Database::fetchOne(
            'SELECT u.*, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.email = :email',
            [':email' => $identifier]
        );

        $hash = $user !== null ? (string) $user['password'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = password_verify($password, $hash);
        $active = $user !== null && ($user['status'] ?? 'aktif') === 'aktif';

        if ($user !== null && $valid && $active) {
            Database::execute('UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id', [':ip' => $ip, ':id' => (int) $user['id']]);
            Database::execute('INSERT INTO login_attempts (identifier, ip_address, success) VALUES (:i, :ip, 1)', [':i' => $identifier, ':ip' => $ip]);
            Audit::log('login', ['entity_type' => 'user', 'entity_id' => (int) $user['id'], 'user_id' => (int) $user['id'], 'role' => (string) ($user['role_name'] ?? '')]);
            return ['ok' => true, 'user' => $user, 'message' => '', 'locked' => false];
        }

        Database::execute('INSERT INTO login_attempts (identifier, ip_address, success) VALUES (:i, :ip, 0)', [':i' => $identifier, ':ip' => $ip]);
        return ['ok' => false, 'user' => null, 'message' => 'Email atau kata sandi tidak sesuai.', 'locked' => false];
    }

    private static function isLockedOut(string $identifier, string $ip): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::LOGIN_WINDOW);
        $count = Database::fetchValue(
            'SELECT COUNT(*) FROM login_attempts WHERE attempted_at > :since AND success = 0 AND (identifier = :identifier OR ip_address = :ip)',
            [':since' => $since, ':identifier' => $identifier, ':ip' => $ip]
        );
        return (int) $count >= self::LOGIN_MAX_ATTEMPTS;
    }

    /**
     * @param array<string,mixed> $user
     * @return array<int,int>
     */
    private static function roleIds(array $user): array
    {
        $ids = [];
        if (!empty($user['role_id'])) {
            $ids[] = (int) $user['role_id'];
        }
        $extra = Database::fetchAll('SELECT role_id FROM user_roles WHERE user_id = :uid', [':uid' => (int) $user['id']]);
        foreach ($extra as $row) {
            $ids[] = (int) $row['role_id'];
        }
        return array_values(array_unique($ids));
    }
}
