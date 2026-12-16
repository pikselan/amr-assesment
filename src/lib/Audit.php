<?php
declare(strict_types=1);

namespace App\Lib;

use App\Database\Database;
use Throwable;

/**
 * Menulis jejak operasi ke audit_logs. Gagal menulis audit tidak boleh
 * menghentikan operasi utama, sehingga setiap error dicatat ke log aplikasi.
 */
final class Audit
{
    /**
     * @param array<string,mixed> $context entity_type, entity_id, old_values, new_values
     */
    public static function log(string $action, array $context = []): void
    {
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $payload = [
            'user_id' => isset($context['user_id']) ? (int) $context['user_id'] : (isset($_SESSION) ? ($_SESSION['user_id'] ?? null) : null),
            'role' => null,
            'action' => $action,
            'entity_type' => $context['entity_type'] ?? null,
            'entity_id' => isset($context['entity_id']) ? (int) $context['entity_id'] : null,
            'old_values' => isset($context['old_values']) ? json_encode($context['old_values'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            'new_values' => isset($context['new_values']) ? json_encode($context['new_values'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : null,
            'ip_address' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
            'request_id' => (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '') ?: bin2hex(random_bytes(8)),
            'created_at' => $now,
        ];
        try {
            $user = Auth::user();
            if ($user !== null && !isset($context['user_id'])) {
                $payload['user_id'] = (int) $user['id'];
            }
            if (isset($context['role'])) {
                $payload['role'] = (string) $context['role'];
            } elseif ($user !== null) {
                $payload['role'] = (string) ($user['role_name'] ?? '');
            }
            Database::execute(
                'INSERT INTO audit_logs (user_id, role, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, request_id, created_at)
                 VALUES (:user_id, :role, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, :ua, :rid, :created_at)',
                [
                    ':user_id' => $payload['user_id'],
                    ':role' => $payload['role'],
                    ':action' => $payload['action'],
                    ':entity_type' => $payload['entity_type'],
                    ':entity_id' => $payload['entity_id'],
                    ':old_values' => $payload['old_values'],
                    ':new_values' => $payload['new_values'],
                    ':ip' => $payload['ip_address'],
                    ':ua' => $payload['user_agent'],
                    ':rid' => $payload['request_id'],
                    ':created_at' => $payload['created_at'],
                ]
            );
        } catch (Throwable $e) {
            Logger::error('Gagal menulis audit log.', ['action' => $action, 'message' => $e->getMessage()]);
        }
    }
}
