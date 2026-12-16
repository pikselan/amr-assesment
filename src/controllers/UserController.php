<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Database;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Lib\Audit;
use App\Lib\Auth;
use App\Lib\Config;
use App\Lib\Pagination;
use App\Lib\Validator;

final class UserController
{
    /**
     * @return array<string,string>
     */
    private const MESSAGES = [
        'name' => ['required' => 'Nama user wajib diisi.'],
        'email' => ['required' => 'Email wajib diisi.'],
        'password' => ['min' => 'Kata sandi minimal 8 karakter.'],
    ];

    public function index(Request $request): Response
    {
        Auth::requirePermission('user.view');
        $instansiId = Auth::isSuperadmin() ? null : Auth::instansiId();
        $query = $request->query();
        $where = ['u.status <> \'nonaktif\''];
        $params = [];
        if ($instansiId !== null) {
            $where[] = 'u.instansi_id = :iid';
            $params[':iid'] = $instansiId;
        }
        $role = is_string($query['role'] ?? null) ? trim((string) $query['role']) : '';
        if ($role !== '') {
            $where[] = 'r.name = :role';
            $params[':role'] = $role;
        }
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        if ($search !== '') {
            $where[] = '(u.name LIKE :search OR u.email LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE ' . implode(' AND ', $where), $params);
        $pagination = Pagination::fromRequest($query, $total);
        $rows = Database::fetchAll(
            'SELECT u.*, r.name AS role_name, r.display_name AS role_display, i.nama AS instansi_nama
             FROM users u LEFT JOIN roles r ON r.id = u.role_id LEFT JOIN instansi i ON i.id = u.instansi_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.name ASC LIMIT ' . $pagination->limit() . ' OFFSET ' . $pagination->offset(),
            $params
        );
        return Response::view('user/index', [
            'title' => 'Pengguna — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'user',
            'rows' => $rows,
            'pagination' => $pagination,
            'roles' => Database::fetchAll('SELECT id, name, display_name FROM roles ORDER BY id'),
            'filters' => ['role' => $role, 'search' => $search],
            'canCreate' => Auth::can('user.create'),
            'canUpdate' => Auth::can('user.update'),
            'canDelete' => Auth::can('user.delete'),
        ]);
    }

    public function create(Request $request): Response
    {
        Auth::requirePermission('user.create');
        $allowed = $this->allowedRoles();
        if ($allowed === []) {
            throw new HttpException(403, 'FORBIDDEN', 'Role Anda tidak mengizinkan pembuatan user.');
        }
        return Response::view('user/form', [
            'title' => 'Tambah Pengguna — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'user',
            'form' => ['name' => '', 'email' => '', 'role_id' => $allowed[0], 'status' => 'aktif', 'avatar' => '', 'instansi_id' => Auth::instansiId() ?? ''],
            'roles' => $this->roleOptions($allowed),
            'errors' => [],
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('user.create');
        $data = $this->validated($request, true);
        $allowed = $this->allowedRoles();
        $roleId = (int) ($data['role_id'] ?? 0);
        $role = Database::fetchOne('SELECT * FROM roles WHERE id = :id', [':id' => $roleId]);
        if ($role === null || !in_array($role['name'], $allowed, true)) {
            throw new HttpException(403, 'FORBIDDEN', 'Pilihan role tidak diizinkan untuk akun Anda.');
        }
        $instansiId = $this->instansiForWrite($request, $data['instansi_id'] ?? null);
        if ($this->emailExists($data['email'], null)) {
            throw new HttpException(409, 'DUPLICATE', 'Email sudah dipakai user lain.');
        }
        $id = Database::insert(
            'INSERT INTO users (role_id, instansi_id, name, email, avatar, password, status, created_at, updated_at)
             VALUES (:role, :iid, :name, :email, :avatar, :password, :status, :created, :updated)',
            [
                ':role' => $roleId,
                ':iid' => $instansiId,
                ':name' => $data['name'],
                ':email' => $data['email'],
                ':avatar' => $data['avatar'] ?? null,
                ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':status' => $data['status'] ?? 'aktif',
                ':created' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
                ':updated' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ]
        );
        Audit::log('user.create', ['entity_type' => 'user', 'entity_id' => (int) $id]);
        flash('success', 'User berhasil ditambahkan.');
        return Response::redirect('/user');
    }

    public function edit(Request $request, string $id): Response
    {
        Auth::requirePermission('user.update');
        $user = $this->find((int) $id);
        return Response::view('user/form', [
            'title' => 'Ubah Pengguna — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'user',
            'form' => ['name' => $user['name'], 'email' => $user['email'], 'role_id' => (string) $user['role_id'], 'status' => $user['status'], 'avatar' => $user['avatar'] ?? '', 'instansi_id' => (string) ($user['instansi_id'] ?? '')],
            'user' => $user,
            'roles' => $this->roleOptions($this->allowedRoles()),
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('user.update');
        $user = $this->find((int) $id);
        if ((int) $user['id'] === Auth::user_id()) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengubah role atau status diri sendiri.');
        }
        $data = $this->validated($request, false);
        $allowed = $this->allowedRoles();
        $newRoleId = $data['role_id'] ?? $user['role_id'];
        $role = Database::fetchOne('SELECT * FROM roles WHERE id = :id', [':id' => (int) $newRoleId]);
        if ($role === null || !in_array($role['name'], $allowed, true)) {
            throw new HttpException(403, 'FORBIDDEN', 'Pilihan role tidak diizinkan untuk akun Anda.');
        }
        if ($role['name'] === 'superadmin' && !Auth::isSuperadmin()) {
            throw new HttpException(403, 'FORBIDDEN', 'Hanya superadmin yang dapat mengelola role superadmin.');
        }
        if ($data['email'] !== null && $this->emailExists($data['email'], (int) $id)) {
            throw new HttpException(409, 'DUPLICATE', 'Email sudah dipakai user lain.');
        }

        $fields = ['name', 'email', 'avatar', 'status'];
        $params = [];
        foreach ($fields as $field) {
            $params[':' . $field] = $data[$field] ?? null;
        }
        $params[':role'] = $newRoleId;
        $params[':status'] = $data['status'] ?? $user['status'];
        $params[':updated'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $params[':id'] = (int) $id;
        Database::execute('UPDATE users SET name = :name, email = :email, avatar = :avatar, status = :status, role_id = :role, updated_at = :updated WHERE id = :id', $params);
        if (!empty($data['password'])) {
            Database::execute('UPDATE users SET password = :password WHERE id = :id', [
                ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':id' => (int) $id,
            ]);
        }
        Audit::log('user.update', ['entity_type' => 'user', 'entity_id' => (int) $id]);
        flash('success', 'Data user berhasil diperbarui.');
        return Response::redirect('/user');
    }

    public function destroy(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('user.delete');
        $user = $this->find((int) $id);
        if ((int) $user['id'] === Auth::user_id()) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat menonaktifkan diri sendiri.');
        }
        $role = Database::fetchOne('SELECT * FROM roles WHERE id = :id', [':id' => (int) $user['role_id']]);
        if ($role !== null && $role['name'] === 'superadmin' && !Auth::isSuperadmin()) {
            throw new HttpException(403, 'FORBIDDEN', 'Hanya superadmin yang dapat menonaktifkan superadmin.');
        }
        $remaining = (int) Database::fetchValue(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'superadmin' AND u.status = 'aktif' AND u.id <> :id",
            [':id' => (int) $id]
        );
        if ($remaining === 0) {
            throw new HttpException(409, 'LAST_ADMIN', 'Tidak dapat menonaktifkan satu-satunya superadmin yang masih aktif.');
        }
        Database::execute('UPDATE users SET status = :status, updated_at = :now WHERE id = :id', [
            ':status' => 'nonaktif',
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':id' => (int) $id,
        ]);
        Audit::log('user.disable', ['entity_type' => 'user', 'entity_id' => (int) $id]);
        flash('success', 'User dinonaktifkan. Login untuk user tersebut tidak lagi diperbolehkan.');
        return Response::redirect('/user');
    }

    /**
     * @return array<string,mixed>
     */
    private function find(int $id): array
    {
        $row = Database::fetchOne('SELECT u.*, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = :id', [':id' => $id]);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'User tidak ditemukan.');
        }
        if (!Auth::canAccessInstansi((int) ($row['instansi_id'] ?? 0))) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses user instansi ini.');
        }
        if (!Auth::isSuperadmin() && !in_array($row['role_name'] ?? '', $this->allowedRoles(), true)) {
            throw new HttpException(403, 'FORBIDDEN', 'Role user di luar cakupan Anda.');
        }
        return $row;
    }

    private function emailExists(string $email, ?int $exceptId): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email AND status <> \'nonaktif\'';
        $params = [':email' => strtolower(trim($email))];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except';
            $params[':except'] = $exceptId;
        }
        return (int) Database::fetchValue($sql, $params) > 0;
    }

    private function instansiForWrite(Request $request, mixed $requested): int
    {
        if (Auth::isSuperadmin()) {
            if (is_scalar($requested) && (string) $requested !== '') {
                $id = (int) $requested;
                $instansi = Database::fetchOne('SELECT * FROM instansi WHERE id = :id AND status = \'aktif\'', [':id' => $id]);
                if ($instansi === null) {
                    throw new HttpException(404, 'INSTANSI_NOT_FOUND', 'Instansi tidak ditemukan.');
                }
                return $id;
            }
            $current = Auth::instansiId();
            if ($current !== null) {
                return $current;
            }
            return (int) Database::fetchValue('SELECT MIN(id) FROM instansi WHERE status = \'aktif\'');
        }
        $id = Auth::instansiId();
        if ($id === null) {
            throw new HttpException(403, 'FORBIDDEN', 'Instansi Anda belum ditentukan.');
        }
        return $id;
    }

    /**
     * @return array<int,string>
     */
    private function allowedRoles(): array
    {
        if (Auth::isSuperadmin()) {
            return ['superadmin', 'admin', 'staff', 'petugas'];
        }
        if (Auth::hasRole('admin')) {
            return ['staff', 'petugas'];
        }
        if (Auth::hasRole('staff')) {
            return ['petugas'];
        }
        return [];
    }

    /**
     * @param array<int,string> $allowed
     * @return array<int,array<string,mixed>>
     */
    private function roleOptions(array $allowed): array
    {
        $rows = Database::fetchAll('SELECT id, name, display_name FROM roles ORDER BY id');
        return array_values(array_filter($rows, static fn (array $row): bool => in_array($row['name'], $allowed, true)));
    }

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request, bool $create): array
    {
        $data = [];
        foreach (['name', 'email', 'avatar', 'status', 'role_id', 'instansi_id', 'password'] as $field) {
            $raw = $request->input($field);
            $data[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'avatar' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'role_id' => ['required', 'integer'],
            'instansi_id' => ['required', 'integer'],
            'password' => $create ? ['required', 'min:8'] : ['nullable', 'min:8'],
        ];
        return Validator::make($data, $rules, self::MESSAGES)->validate();
    }
}
