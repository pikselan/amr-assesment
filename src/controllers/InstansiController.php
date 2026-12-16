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
use App\Lib\Validator;

final class InstansiController
{
    /**
     * @return array<string,string>
     */
    private const MESSAGES = [
        'kode' => ['required' => 'Kode instansi wajib diisi.'],
        'nama' => ['required' => 'Nama instansi wajib diisi.'],
    ];

    public function index(Request $request): Response
    {
        Auth::requirePermission('instansi.view');
        $instansi = Auth::isSuperadmin()
            ? Database::fetchAll('SELECT * FROM instansi ORDER BY urutan, nama')
            : Database::fetchAll('SELECT * FROM instansi WHERE id = :id ORDER BY urutan, nama', [':id' => Auth::instansiId()]);
        return Response::view('instansi/index', [
            'title' => 'Instansi — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'instansi',
            'instansi' => $instansi,
            'canManage' => Auth::can('instansi.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        Auth::requirePermission('instansi.create');
        return Response::view('instansi/form', [
            'title' => 'Tambah Instansi — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'instansi',
            'form' => ['kode' => '', 'nama' => '', 'alamat' => '', 'telepon' => '', 'email' => '', 'status' => 'aktif', 'urutan' => '0'],
            'errors' => [],
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('instansi.create');
        $data = $this->validated($request);
        if ($this->exists($data['kode'])) {
            throw new HttpException(409, 'DUPLICATE', 'Kode instansi sudah digunakan.');
        }
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $id = Database::insert(
            'INSERT INTO instansi (kode, nama, alamat, telepon, email, logo_path, status, urutan, created_by, created_at, updated_at)
             VALUES (:kode, :nama, :alamat, :telepon, :email, :logo, :status, :urutan, :actor, :created, :updated)',
            [
                ':kode' => $data['kode'],
                ':nama' => $data['nama'],
                ':alamat' => $data['alamat'] ?? null,
                ':telepon' => $data['telepon'] ?? null,
                ':email' => $data['email'] ?? null,
                ':logo' => $data['logo_path'] ?? null,
                ':status' => $data['status'] ?? 'aktif',
                ':urutan' => (int) ($data['urutan'] ?? 0),
                ':actor' => Auth::user_id(),
                ':created' => $now,
                ':updated' => $now,
            ]
        );
        Audit::log('instansi.create', ['entity_type' => 'instansi', 'entity_id' => (int) $id]);
        flash('success', 'Instansi berhasil ditambahkan.');
        return Response::redirect('/instansi');
    }

    public function edit(Request $request, string $id): Response
    {
        Auth::requirePermission('instansi.update');
        $instansi = $this->find((int) $id);
        return Response::view('instansi/form', [
            'title' => 'Ubah Instansi — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'instansi',
            'form' => array_merge($instansi, ['urutan' => (string) ($instansi['urutan'] ?? 0)]),
            'instansi' => $instansi,
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('instansi.update');
        $instansi = $this->find((int) $id);
        $data = $this->validated($request);
        if ($this->exists($data['kode'], (int) $id)) {
            throw new HttpException(409, 'DUPLICATE', 'Kode instansi sudah digunakan.');
        }
        $fields = ['nama', 'alamat', 'telepon', 'email', 'logo_path', 'status', 'urutan'];
        $params = [];
        foreach ($fields as $field) {
            $params[':' . $field] = $data[$field] ?? null;
        }
        $params[':updated'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $params[':id'] = (int) $id;
        Database::execute('UPDATE instansi SET ' . implode(', ', array_map(static fn (string $f): string => $f . ' = :' . $f, $fields)) . ', updated_at = :updated WHERE id = :id', $params);
        Audit::log('instansi.update', ['entity_type' => 'instansi', 'entity_id' => (int) $id]);
        flash('success', 'Data instansi berhasil diperbarui.');
        return Response::redirect('/instansi');
    }

    public function destroy(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('instansi.delete');
        $instansi = $this->find((int) $id);
        Database::execute('UPDATE instansi SET status = :status, updated_at = :now WHERE id = :id', [
            ':status' => 'nonaktif',
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':id' => (int) $id,
        ]);
        Audit::log('instansi.disable', ['entity_type' => 'instansi', 'entity_id' => (int) $id]);
        flash('success', 'Instansi dinonaktifkan. Data historis tetap dipertahankan.');
        return Response::redirect('/instansi');
    }

    /**
     * @return array<string,mixed>
     */
    private function find(int $id): array
    {
        $row = Database::fetchOne('SELECT * FROM instansi WHERE id = :id', [':id' => $id]);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Instansi tidak ditemukan.');
        }
        return $row;
    }

    private function exists(string $kode, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM instansi WHERE kode = :kode';
        $params = [':kode' => $kode];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except';
            $params[':except'] = $exceptId;
        }
        return (int) Database::fetchValue($sql, $params) > 0;
    }

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        $data = [];
        foreach (['kode', 'nama', 'alamat', 'telepon', 'email', 'logo_path', 'status', 'urutan'] as $field) {
            $raw = $request->input($field);
            $data[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        $data['urutan'] = $data['urutan'] ?? '0';
        return Validator::make($data, [
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'urutan' => ['nullable', 'integer'],
        ], self::MESSAGES)->validate();
    }
}
