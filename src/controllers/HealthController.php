<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Database;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Lib\Config;
use App\Lib\Logger;
use Throwable;

final class HealthController
{
    /**
     * @return array<string,mixed>
     */
    public function checks(): array
    {
        $result = [
            'php_version' => PHP_VERSION,
            'app_timezone' => (string) Config::get('app.timezone', 'Asia/Jakarta'),
            'database' => ['ok' => false, 'message' => ''],
            'tables' => ['ok' => false, 'missing' => [], 'count' => 0],
            'schema_version' => null,
            'counts' => [],
            'uploads_writable' => is_writable((string) Config::get('paths.uploads', '')),
            'session' => session_status(),
            'ok' => false,
        ];

        try {
            $pdo = Database::pdo();
            $pdo->query('SELECT 1')->fetchColumn();
            $result['database'] = ['ok' => true, 'message' => 'Koneksi berhasil'];
        } catch (Throwable $exception) {
            $result['database'] = ['ok' => false, 'message' => $this->safeMessage($exception)];
            Logger::error('Health check: database gagal.', ['message' => $exception->getMessage()]);
        }

        if ($result['database']['ok']) {
            $tableRows = Database::fetchAll('SHOW TABLES');
            $tableColumn = $tableRows !== [] ? array_key_first($tableRows[0]) : 'Tables_in_' . Config::get('db.name', 'amr_lisna');
            $tables = array_column($tableRows, $tableColumn);
            $required = [
                'instansi', 'subsistem', 'roles', 'users', 'permissions', 'permission_role',
                'pelanggans', 'data_kegiatans', 'kegiatans', 'data_types', 'data_rows',
                'settings', 'audit_logs', 'api_tokens',
            ];
            $missing = array_values(array_diff($required, $tables));
            $result['tables'] = ['ok' => $missing === [], 'missing' => $missing, 'count' => count($tables)];
            $version = Database::fetchOne('SELECT version FROM schema_version ORDER BY applied_at DESC LIMIT 1');
            $result['schema_version'] = $version['version'] ?? null;
            foreach (['users' => 'users', 'pelanggans' => 'pelanggans', 'data_kegiatans' => 'data_kegiatans', 'instansi' => 'instansi', 'subsistem' => 'subsistem'] as $label => $table) {
                try {
                    $result['counts'][$label] = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . $table . '`');
                } catch (Throwable) {
                    $result['counts'][$label] = null;
                }
            }
        }

        $result['ok'] = $result['database']['ok'] && $result['tables']['ok'];
        return $result;
    }

    public function index(Request $request, array $params = []): Response
    {
        if ($request->acceptsJson() || $request->path() === '/api/v1/health') {
            return $this->json();
        }
        return Response::view('health', [
            'title' => 'Status Sistem',
            'checks' => $this->checks(),
        ]);
    }

    public function json(Request $request, array $params = []): Response
    {
        $checks = $this->checks();
        $payload = [
            'success' => $checks['ok'],
            'data' => $checks,
            'meta' => ['app' => Config::get('app.name', 'AMR Lisna'), 'version' => APP_VERSION],
        ];
        return Response::json($payload, $checks['ok'] ? 200 : 503);
    }

    private function safeMessage(Throwable $exception): string
    {
        if ((bool) Config::get('app.debug', false)) {
            return $exception->getMessage();
        }
        return 'Koneksi database gagal. Cek konfigurasi .env.';
    }
}
