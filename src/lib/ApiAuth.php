<?php
declare(strict_types=1);

namespace App\Lib;

use App\Database\Database;
use App\Http\HttpException;
use App\Http\Request;
use DateTimeImmutable;

/**
 * Autentikasi token API v1. Token plaintext hanya muncul saat diterbitkan;
 * database menyimpan SHA-256 hash.
 */
final class ApiAuth
{
    public static function authenticate(Request $request): array
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            throw new HttpException(401, 'UNAUTHENTICATED', 'Token API tidak ditemukan atau formatnya salah.');
        }

        $hash = hash('sha256', $matches[1]);
        $row = Database::fetchOne(
            'SELECT t.id AS token_id, t.user_id, t.name AS token_name, t.scopes,
                    u.id, u.name, u.email, u.role_id, u.instansi_id, u.status,
                    r.name AS role_name, i.kode AS instansi_kode, i.nama AS instansi_nama
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN roles r ON r.id = u.role_id
             LEFT JOIN instansi i ON i.id = u.instansi_id
             WHERE t.token_hash = :hash
               AND t.revoked_at IS NULL
               AND t.expires_at > NOW()
               AND u.status = \'aktif\'
               AND (u.instansi_id IS NULL OR i.status = \'aktif\')
             LIMIT 1',
            [':hash' => $hash]
        );
        if ($row === null) {
            throw new HttpException(401, 'UNAUTHENTICATED', 'Token sudah kedaluwarsa atau dicabut.');
        }

        self::enforceRateLimit((int) $row['token_id'], $request->ip());
        Database::execute(
            'UPDATE api_tokens SET last_used_at = NOW(), last_used_ip = :ip WHERE id = :id',
            [':ip' => $request->ip(), ':id' => (int) $row['token_id']]
        );

        return $row;
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function isSuperadmin(array $user): bool
    {
        return (string) ($user['role_name'] ?? '') === 'superadmin';
    }

    /**
     * @param array<string,mixed> $user
     * @return array<int,string>
     */
    public static function permissions(array $user): array
    {
        if (self::isSuperadmin($user)) {
            return array_values(array_map(
                static fn (array $row): string => (string) ($row['key'] ?? ''),
                Database::fetchAll('SELECT key FROM permissions ORDER BY key')
            ));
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
        return array_values(array_unique(array_map(
            static fn (array $row): string => (string) ($row['key'] ?? ''),
            $rows
        )));
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function can(array $user, string $key): bool
    {
        if ($key === '') {
            return false;
        }
        if (self::isSuperadmin($user)) {
            return true;
        }
        return in_array($key, self::permissions($user), true);
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function canAccessInstansi(array $user, int $instansiId): bool
    {
        if (self::isSuperadmin($user)) {
            return true;
        }
        return (int) ($user['instansi_id'] ?? 0) === $instansiId;
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function scopeInstansi(array $user, Request $request): ?int
    {
        if (self::isSuperadmin($user)) {
            $raw = $request->query()['instansi_id'] ?? $request->input('instansi_id');
            if (is_scalar($raw) && (string) $raw !== '') {
                return (int) $raw;
            }
            return null;
        }
        $id = (int) ($user['instansi_id'] ?? 0);
        if ($id <= 0) {
            throw new HttpException(403, 'FORBIDDEN', 'Instansi Anda belum ditentukan.');
        }
        return $id;
    }

    /**
     * @param array<string,mixed> $user
     */
    public static function instansiForWrite(array $user, mixed $requested): int
    {
        if (self::isSuperadmin($user)) {
            if (is_scalar($requested) && (string) $requested !== '') {
                $id = (int) $requested;
                $instansi = Database::fetchOne('SELECT * FROM instansi WHERE id = :id AND status = \'aktif\'', [':id' => $id]);
                if ($instansi === null) {
                    throw new HttpException(404, 'INSTANSI_NOT_FOUND', 'Instansi tidak ditemukan.');
                }
                return $id;
            }
            $current = (int) ($user['instansi_id'] ?? 0);
            if ($current > 0) {
                return $current;
            }
            $fallback = (int) Database::fetchValue('SELECT MIN(id) FROM instansi WHERE status = \'aktif\'');
            if ($fallback <= 0) {
                throw new HttpException(404, 'INSTANSI_NOT_FOUND', 'Tidak ada instansi aktif.');
            }
            return $fallback;
        }
        $id = (int) ($user['instansi_id'] ?? 0);
        if ($id <= 0) {
            throw new HttpException(403, 'FORBIDDEN', 'Instansi Anda belum ditentukan.');
        }
        return $id;
    }

    /**
     * @return array<string,mixed>
     */
    public static function issueTokens(int $userId, ?string $name = null): array
    {
        $accessToken = bin2hex(random_bytes(32));
        $refreshToken = bin2hex(random_bytes(48));
        $ttlHours = max(1, (int) Config::get('api.access_token_ttl', 24));
        $refreshDays = max(1, (int) Config::get('api.refresh_token_ttl', 30));
        $now = new DateTimeImmutable('now');
        $expiresAt = $now->modify('+' . $ttlHours . ' hours')->format('Y-m-d H:i:s');
        $refreshExpiresAt = $now->modify('+' . $refreshDays . ' days')->format('Y-m-d H:i:s');

        Database::execute(
            'INSERT INTO api_tokens (user_id, name, token_hash, refresh_token_hash, scopes, expires_at, refresh_expires_at, created_at)
             VALUES (:user_id, :name, :token_hash, :refresh_hash, :scopes, :expires_at, :refresh_expires_at, NOW())',
            [
                ':user_id' => $userId,
                ':name' => $name !== null ? substr($name, 0, 120) : 'API client',
                ':token_hash' => hash('sha256', $accessToken),
                ':refresh_hash' => hash('sha256', $refreshToken),
                ':scopes' => 'pelanggan.view,pelanggan.create,pelanggan.update,pelanggan.delete,pelanggan.import,pelanggan.export,kegiatan.view,kegiatan.create,kegiatan.update,kegiatan.delete,kegiatan.export,activity_types.view,staff.view',
                ':expires_at' => $expiresAt,
                ':refresh_expires_at' => $refreshExpiresAt,
            ]
        );

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $ttlHours * 3600,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function refresh(string $refreshToken): array
    {
        $hash = hash('sha256', $refreshToken);
        $row = Database::fetchOne(
            'SELECT t.id, t.user_id, t.refresh_expires_at, u.status
             FROM api_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.refresh_token_hash = :hash AND t.revoked_at IS NULL AND u.status = \'aktif\' LIMIT 1',
            [':hash' => $hash]
        );
        if ($row === null || $row['refresh_expires_at'] === null) {
            throw new HttpException(401, 'UNAUTHENTICATED', 'Refresh token tidak valid.');
        }
        $expires = strtotime((string) $row['refresh_expires_at']);
        if ($expires === false || $expires < time()) {
            throw new HttpException(401, 'UNAUTHENTICATED', 'Refresh token sudah kedaluwarsa.');
        }

        Database::execute('UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id', [':id' => (int) $row['id']]);
        return self::issueTokens((int) $row['user_id']);
    }

    public static function revoke(int $tokenId): void
    {
        Database::execute('UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id', [':id' => (int) $tokenId]);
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

    private static function enforceRateLimit(int $tokenId, string $ip): void
    {
        $window = date('Y-m-d H:i:00');
        $limit = max(1, (int) Config::get('api.rate_limit_per_minute', 120));
        Database::execute(
            'INSERT INTO api_rate_limits (token_id, window_start, request_count) VALUES (:token_id, :window, 1)
             ON DUPLICATE KEY UPDATE request_count = request_count + 1',
            [':token_id' => $tokenId, ':window' => $window]
        );
        $count = (int) Database::fetchValue(
            'SELECT request_count FROM api_rate_limits WHERE token_id = :token_id AND window_start = :window',
            [':token_id' => $tokenId, ':window' => $window]
        );
        if ($count > $limit) {
            throw new HttpException(429, 'RATE_LIMITED', 'Batas request per menit terlewati. Coba lagi sebentar lagi.');
        }
    }
}
