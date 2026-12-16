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
use App\Lib\Csrf;
use App\Lib\Validator;

final class SubsistemController
{
    /**
     * @return array<string,string>
     */
    private const MESSAGES = [
        'kode' => ['required' => 'Kode subsistem wajib diisi.'],
        'nama' => ['required' => 'Nama subsistem wajib diisi.'],
    ];

    public function index(Request $request): Response
    {
        Auth::requirePermission('subsistem.view');
        $instansiId = Auth::instansiId();
        if ($instansiId === null && !Auth::isSuperadmin()) {
            throw new HttpException(403, 'FORBIDDEN', 'Instansi Anda belum ditentukan.');
        }
        $rows = Database::fetchAll(
            'SELECT s.*, i.nama AS instansi_nama FROM subsistem s LEFT JOIN instansi i ON i.id = s.instansi_id'
            . ($instansiId === null ? '' : ' WHERE s.instansi_id = :iid') . ' ORDER BY s.instansi_id, s.urutan, s.nama',
            $instansiId === null ? [] : [':iid' => $instansiId]
        );
        return Response::view('subsistem/index', [
            'title' => 'Subsistem — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'subsistem',
            'subsistem' => $rows,
            'canManage' => Auth::can('subsistem.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        Auth::requirePermission('subsistem.create');
        $instansiId = Auth::isSuperadmin()
            ? (Auth::instansiId() ?? (int) Database::fetchValue('SELECT MIN(id) FROM instansi WHERE status = \'aktif\''))
            : (int) Auth::instansiId();
        return Response::view('subsistem/form', [
            'title' => 'Tambah Subsistem — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'subsistem',
            'form' => ['instansi_id' => $instansiId, 'kode' => '', 'nama' => '', 'deskripsi' => '', 'status' => 'aktif', 'urutan' => '0'],
            'errors' => [],
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('subsistem.create');
        $data = $this->validated($request);
        $instansiId = $this->instansiForWrite($request, $data['instansi_id']);
        if ($this->exists($instansiId, $data['kode'])) {
            throw new HttpException(409, 'DUPLICATE', 'Kode subsistem sudah digunakan pada instansi ini.');
        }
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $id = Database::insert(
            'INSERT INTO subsistem (instansi_id, kode, nama, deskripsi, status, urutan, created_at, updated_at)
             VALUES (:iid, :kode, :nama, :deskripsi, :status, :urutan, :created, :updated)',
            [
                ':iid' => $instansiId,
                ':kode' => $data['kode'],
                ':nama' => $data['nama'],
                ':deskripsi' => $data['deskripsi'] ?? null,
                ':status' => $data['status'] ?? 'aktif',
                ':urutan' => (int) ($data['urutan'] ?? 0),
                ':created' => $now,
                ':updated' => $now,
            ]
        );
        Audit::log('subsistem.create', ['entity_type' => 'subsistem', 'entity_id' => (int) $id]);
        flash('success', 'Subsistem berhasil ditambahkan.');
        return Response::redirect('/subsistem');
    }

    public function edit(Request $request, string $id): Response
    {
        Auth::requirePermission('subsistem.update');
        $subsistem = $this->find((int) $id);
        return Response::view('subsistem/form', [
            'title' => 'Ubah Subsistem — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'subsistem',
            'form' => array_merge($subsistem, ['urutan' => (string) ($subsistem['urutan'] ?? 0)]),
            'subsistem' => $subsistem,
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('subsistem.update');
        $subsistem = $this->find((int) $id);
        $data = $this->validated($request);
        if ($this->exists((int) $subsistem['instansi_id'], $data['kode'], (int) $id)) {
            throw new HttpException(409, 'DUPLICATE', 'Kode subsistem sudah digunakan pada instansi ini.');
        }
        $fields = ['kode', 'nama', 'deskripsi', 'status', 'urutan'];
        $params = [];
        foreach ($fields as $field) {
            $params[':' . $field] = $data[$field] ?? null;
        }
        $params[':updated'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $params[':id'] = (int) $id;
        Database::execute('UPDATE subsistem SET ' . implode(', ', array_map(static fn (string $f): string => $f . ' = :' . $f, $fields)) . ', updated_at = :updated WHERE id = :id', $params);
        Audit::log('subsistem.update', ['entity_type' => 'subsistem', 'entity_id' => (int) $id]);
        flash('success', 'Data subsistem berhasil diperbarui.');
        return Response::redirect('/subsistem');
    }

    public function destroy(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('subsistem.delete');
        $subsistem = $this->find((int) $id);
        Database::execute('UPDATE subsistem SET status = :status, updated_at = :now WHERE id = :id', [
            ':status' => 'nonaktif',
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':id' => (int) $id,
        ]);
        Audit::log('subsistem.disable', ['entity_type' => 'subsistem', 'entity_id' => (int) $id]);
        flash('success', 'Subsistem dinonaktifkan.');
        return Response::redirect('/subsistem');
    }

    /**
     * @return array<string,mixed>
     */
    private function find(int $id): array
    {
        $row = Database::fetchOne('SELECT * FROM subsistem WHERE id = :id', [':id' => $id]);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Subsistem tidak ditemukan.');
        }
        return $row;
    }

    private function exists(int $instansiId, string $kode, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subsistem WHERE instansi_id = :iid AND kode = :kode';
        $params = [':iid' => $instansiId, ':kode' => $kode];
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
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        $data = [];
        foreach (['instansi_id', 'kode', 'nama', 'deskripsi', 'status', 'urutan'] as $field) {
            $raw = $request->input($field);
            $data[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        $data['urutan'] = $data['urutan'] ?? '0';
        return Validator::make($data, [
            'instansi_id' => ['required', 'integer'],
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'urutan' => ['nullable', 'integer'],
        ], self::MESSAGES)->validate();
    }
}
