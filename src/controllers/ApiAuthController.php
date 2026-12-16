<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Database;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Lib\ApiAuth;
use App\Lib\ApiResponse;
use App\Lib\Auth;
use App\Lib\Config;

final class ApiAuthController
{
    public function login(Request $request): Response
    {
        $data = $request->jsonBody();
        $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $password = is_string($data['password'] ?? null) ? (string) $data['password'] : '';
        if ($email === '' || $password === '') {
            return ApiResponse::error('VALIDATION_ERROR', 'Email dan kata sandi wajib diisi.', [
                'email' => ['Email wajib diisi.'],
                'password' => ['Kata sandi wajib diisi.'],
            ], 422);
        }

        $result = Auth::attempt($email, $password, $request->ip());
        if (!$result['ok'] || $result['user'] === null) {
            return ApiResponse::error('UNAUTHENTICATED', $result['message'], [], 401);
        }

        $user = $result['user'];
        $instansi = Database::fetchOne('SELECT * FROM instansi WHERE id = :id', [':id' => (int) ($user['instansi_id'] ?? 0)]);
        $subsistem = null;
        $subsistemId = $data['subsistem_id'] ?? null;
        if ($subsistemId !== null && (string) $subsistemId !== '') {
            $subsistem = Database::fetchOne(
                'SELECT * FROM subsistem WHERE id = :id AND instansi_id = :iid AND status = \'aktif\' LIMIT 1',
                [':id' => (int) $subsistemId, ':iid' => (int) ($user['instansi_id'] ?? 0)]
            );
            if ($subsistem === null) {
                return ApiResponse::error('SUBSISTEM_INVALID', 'Subsistem tidak milik instansi user.', [], 422);
            }
        }

        $tokens = ApiAuth::issueTokens((int) $user['id'], 'API v1');
        return ApiResponse::success([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type' => $tokens['token_type'],
            'expires_in' => $tokens['expires_in'],
            'user' => [
                'id' => (int) $user['id'],
                'name' => (string) ($user['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'role' => (string) ($user['role_name'] ?? ''),
                'instansi' => $instansi !== null ? [
                    'id' => (int) $instansi['id'],
                    'kode' => (string) ($instansi['kode'] ?? ''),
                    'nama' => (string) ($instansi['nama'] ?? ''),
                ] : null,
                'subsistem' => $subsistem !== null ? [
                    'id' => (int) $subsistem['id'],
                    'nama' => (string) ($subsistem['nama'] ?? ''),
                ] : null,
            ],
        ], ['app' => Config::get('app.name', 'AMR Lisna'), 'version' => APP_VERSION]);
    }

    public function refresh(Request $request): Response
    {
        $data = $request->jsonBody();
        $refreshToken = is_string($data['refresh_token'] ?? null) ? trim($data['refresh_token']) : '';
        if ($refreshToken === '') {
            return ApiResponse::error('VALIDATION_ERROR', 'refresh_token wajib diisi.', ['refresh_token' => ['Refresh token wajib diisi.']], 422);
        }
        try {
            $tokens = ApiAuth::refresh($refreshToken);
        } catch (HttpException $exception) {
            return ApiResponse::error($exception->errorCode, $exception->getMessage(), [], 401);
        }
        return ApiResponse::success([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type' => $tokens['token_type'],
            'expires_in' => $tokens['expires_in'],
        ]);
    }

    public function logout(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        ApiAuth::revoke((int) $user['token_id']);
        return Response::noContent();
    }

    public function me(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        $instansi = Database::fetchOne('SELECT * FROM instansi WHERE id = :id', [':id' => (int) ($user['instansi_id'] ?? 0)]);
        return ApiResponse::success([
            'user' => [
                'id' => (int) $user['id'],
                'name' => (string) ($user['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'role' => (string) ($user['role_name'] ?? ''),
                'instansi' => $instansi !== null ? [
                    'id' => (int) $instansi['id'],
                    'kode' => (string) ($instansi['kode'] ?? ''),
                    'nama' => (string) ($instansi['nama'] ?? ''),
                ] : null,
            ],
            'permissions' => ApiAuth::permissions($user),
        ]);
    }

    public function instances(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        $instansi = ApiAuth::isSuperadmin($user)
            ? Database::fetchAll('SELECT * FROM instansi WHERE status = \'aktif\' ORDER BY urutan, nama')
            : Database::fetchAll('SELECT * FROM instansi WHERE id = :id AND status = \'aktif\' LIMIT 1', [':id' => (int) ($user['instansi_id'] ?? 0)]);

        foreach ($instansi as &$instansiRow) {
            $instansiRow['subsistems'] = Database::fetchAll(
                'SELECT * FROM subsistem WHERE instansi_id = :iid AND status = \'aktif\' ORDER BY urutan, nama',
                [':iid' => (int) $instansiRow['id']]
            );
        }
        unset($instansiRow);

        return ApiResponse::success($instansi);
    }
}
