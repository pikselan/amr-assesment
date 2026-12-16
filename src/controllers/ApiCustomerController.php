<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Database;
use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Lib\ApiAuth;
use App\Lib\ApiResponse;
use App\Lib\Audit;
use App\Lib\Config;
use App\Lib\ExportService;
use App\Lib\Logger;
use App\Lib\PelangganImport;
use App\Lib\Validator;

use Throwable;

final class ApiCustomerController
{
    /** @var array<int,string> */
    private const FIELDS = [
        'id_pelanggan', 'nama', 'alamat', 'telepon', 'tarif_daya', 'daya',
        'nomor_meter', 'merk_meter', 'type_meter', 'nomor_modem', 'merk_modem',
        'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut',
        'kode_box', 'nomor_map', 'status', 'instansi_id',
    ];

    /**
     * @var array<string,array<string,string>>
     */
    private const MESSAGES = [
        'nama' => ['required' => 'Nama pelanggan wajib diisi.'],
        'id_pelanggan' => ['max' => 'ID pelanggan maksimal 100 karakter.'],
        'nomor_meter' => ['max' => 'Nomor meter maksimal 60 karakter.'],
        'status' => ['in' => 'Status tidak valid.'],
    ];

    public function list(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat pelanggan.');
        }
        $query = $request->query();
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        $scope = ApiAuth::scopeInstansi($user, $request);
        if ($scope !== null) {
            $where[] = 'p.instansi_id = :iid';
            $params[':iid'] = $scope;
        }
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        if ($search !== '') {
            $where[] = '(p.id_pelanggan LIKE :search OR p.nama LIKE :search OR p.alamat LIKE :search OR p.nomor_meter LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $status = is_string($query['status'] ?? null) ? trim((string) $query['status']) : '';
        if ($status !== '') {
            $where[] = 'p.status = :status';
            $params[':status'] = $status;
        }
        $tarif = is_string($query['tarif'] ?? null) ? trim((string) $query['tarif']) : '';
        if ($tarif !== '') {
            $where[] = 'p.tarif_daya = :tarif';
            $params[':tarif'] = $tarif;
        }
        $meter = is_string($query['nomor_meter'] ?? null) ? trim((string) $query['nomor_meter']) : '';
        if ($meter !== '') {
            $where[] = 'p.nomor_meter LIKE :meter';
            $params[':meter'] = '%' . $meter . '%';
        }

        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM pelanggans p WHERE ' . implode(' AND ', $where), $params);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? 25);
        $perPage = max(1, min(100, $perPage ?: 25));
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            'SELECT p.*, i.nama AS instansi_nama
             FROM pelanggans p LEFT JOIN instansi i ON i.id = p.instansi_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.nama ASC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        return ApiResponse::success($rows, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat pelanggan.');
        }
        $row = $this->find((int) $id, $user);
        $count = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM data_kegiatans WHERE pelanggan_id = :id AND deleted_at IS NULL',
            [':id' => (int) $row['id']]
        );
        $row['kegiatan_count'] = $count;
        return ApiResponse::success($row);
    }

    public function store(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.create')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin menambah pelanggan.');
        }
        $data = $this->validated($request->jsonBody(), true);
        $instansiId = ApiAuth::instansiForWrite($user, $data['instansi_id'] ?? null);
        if ($this->exists($instansiId, $data['id_pelanggan'] ?? null)) {
            throw new HttpException(409, 'DUPLICATE', 'ID pelanggan sudah digunakan pada instansi ini.');
        }
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $id = Database::insert(
            'INSERT INTO pelanggans (instansi_id, id_pelanggan, nama, alamat, telepon, tarif_daya, daya,
             nomor_meter, merk_meter, type_meter, nomor_modem, merk_modem, type_modem, gsm, provider,
             berkas, nomor_box, nomor_urut, kode_box, nomor_map, status, created_by, updated_by,
             created_at, updated_at)
             VALUES (:iid, :id, :nama, :alamat, :telepon, :tarif, :daya, :meter, :merk_meter, :type_meter,
             :modem, :merk_modem, :type_modem, :gsm, :provider, :berkas, :box, :urut, :kode_box,
             :map, :status, :actor, :actor, :created, :updated)',
            [
                ':iid' => $instansiId,
                ':id' => $data['id_pelanggan'] ?? null,
                ':nama' => $data['nama'],
                ':alamat' => $data['alamat'] ?? null,
                ':telepon' => $data['telepon'] ?? null,
                ':tarif' => $data['tarif_daya'] ?? null,
                ':daya' => $data['daya'] ?? null,
                ':meter' => $data['nomor_meter'] ?? null,
                ':merk_meter' => $data['merk_meter'] ?? null,
                ':type_meter' => $data['type_meter'] ?? null,
                ':modem' => $data['nomor_modem'] ?? null,
                ':merk_modem' => $data['merk_modem'] ?? null,
                ':type_modem' => $data['type_modem'] ?? null,
                ':gsm' => $data['gsm'] ?? null,
                ':provider' => $data['provider'] ?? null,
                ':berkas' => $data['berkas'] ?? null,
                ':box' => $data['nomor_box'] ?? null,
                ':urut' => $data['nomor_urut'] ?? null,
                ':kode_box' => $data['kode_box'] ?? null,
                ':map' => $data['nomor_map'] ?? null,
                ':status' => $data['status'] ?? 'aktif',
                ':actor' => (int) $user['id'],
                ':created' => $now,
                ':updated' => $now,
            ]
        );
        Audit::log('pelanggan.create', ['entity_type' => 'pelanggan', 'entity_id' => (int) $id]);
        return ApiResponse::success($this->findById($id), [], 201);
    }

    public function update(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.update')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengubah pelanggan.');
        }
        $row = $this->find((int) $id, $user);
        $data = $this->validated($request->jsonBody(), false);
        $newId = $data['id_pelanggan'] ?? null;
        if ($newId !== null && $newId !== '' && $this->exists((int) $row['instansi_id'], (string) $newId, (int) $id)) {
            throw new HttpException(409, 'DUPLICATE', 'ID pelanggan sudah digunakan pada instansi ini.');
        }
        $fields = ['nama', 'alamat', 'telepon', 'tarif_daya', 'daya', 'nomor_meter', 'merk_meter', 'type_meter',
            'nomor_modem', 'merk_modem', 'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut',
            'kode_box', 'nomor_map', 'status'];
        $setParams = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $setParams[':' . $field] = $data[$field];
            }
        }
        if (array_key_exists('id_pelanggan', $data)) {
            $setParams[':id_pelanggan'] = $newId;
        }
        $setParams[':updated_by'] = (int) $user['id'];
        $setParams[':updated_at'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $sql = 'UPDATE pelanggans SET ' . implode(', ', array_map(
            static fn (string $field): string => $field . ' = :' . $field,
            array_keys($setParams)
        )) . ' WHERE id = :id';
        Database::execute($sql, $setParams + [':id' => (int) $id]);
        Audit::log('pelanggan.update', ['entity_type' => 'pelanggan', 'entity_id' => (int) $id]);
        return ApiResponse::success($this->findById((int) $id));
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.delete')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin menghapus pelanggan.');
        }
        $row = $this->find((int) $id, $user);
        Database::execute('UPDATE pelanggans SET deleted_at = :now, updated_by = :actor WHERE id = :id', [
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':actor' => (int) $user['id'],
            ':id' => (int) $row['id'],
        ]);
        Audit::log('pelanggan.delete', ['entity_type' => 'pelanggan', 'entity_id' => (int) $row['id']]);
        return Response::noContent();
    }

    public function import(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.import')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengimpor pelanggan.');
        }
        $file = $request->file('file');
        if ($file === null || !$file->isValid()) {
            return ApiResponse::error('VALIDATION_ERROR', 'File CSV tidak diupload.', ['file' => ['File CSV wajib diupload.']], 422);
        }
        $extension = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'txt'], true)) {
            return ApiResponse::error('UNSUPPORTED_MEDIA_TYPE', 'Format file harus CSV (.csv) atau teks (.txt).', [], 415);
        }
        if ($file->size > PelangganImport::MAX_BYTES) {
            return ApiResponse::error('PAYLOAD_TOO_LARGE', 'File terlalu besar (maksimal 20 MB).', [], 413);
        }
        $mode = (string) ($request->input('mode') ?? 'upsert');
        if (!in_array($mode, ['upsert', 'insert'], true)) {
            $mode = 'upsert';
        }
        $instansiId = ApiAuth::instansiForWrite($user, $request->input('instansi_id') ?? $request->query()['instansi_id'] ?? null);
        try {
            $result = PelangganImport::import($file->tmpName, $instansiId, (int) $user['id'], $mode);
        } catch (Throwable $exception) {
            Logger::error('Impor pelanggan API gagal.', ['message' => $exception->getMessage()]);
            return ApiResponse::error('IMPORT_FAILED', 'Impor pelanggan gagal. Lihat log aplikasi untuk detail.', [], 422);
        }
        Audit::log('pelanggan.import', ['entity_type' => 'pelanggan', 'new_values' => [
            'instansi_id' => $instansiId,
            'total' => $result['total'],
            'inserted' => $result['inserted'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
        ]]);
        return ApiResponse::success([
            'instansi_id' => $instansiId,
            'mode' => $mode,
            'total' => $result['total'],
            'inserted' => $result['inserted'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
            'errors' => $result['errors'],
        ]);
    }

    public function export(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'pelanggan.export')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengekspor pelanggan.');
        }
        $query = $request->query();
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        $scope = ApiAuth::scopeInstansi($user, $request);
        if ($scope !== null) {
            $where[] = 'p.instansi_id = :iid';
            $params[':iid'] = $scope;
        }
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        if ($search !== '') {
            $where[] = '(p.id_pelanggan LIKE :search OR p.nama LIKE :search OR p.nomor_meter LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $rows = Database::fetchAll(
            'SELECT p.*, i.nama AS instansi_nama FROM pelanggans p LEFT JOIN instansi i ON i.id = p.instansi_id WHERE ' . implode(' AND ', $where) . ' ORDER BY p.nama ASC',
            $params
        );
        $includeInstansi = $scope === null;
        $headers = ExportService::customerHeaders($includeInstansi);
        $exportRows = [];
        $number = 0;
        foreach ($rows as $row) {
            $number++;
            $exportRows[] = ExportService::customerRow($row, $number, $includeInstansi);
        }
        $directory = dirname(__DIR__, 2) . '/storage/exports';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new HttpException(500, 'EXPORT_FAILED', 'Direktori ekspor tidak dapat dibuat.');
        }
        $path = $directory . '/pelanggan_api_' . ($scope ?? 'semua') . '_' . date('Ymd-His') . '.csv';
        ExportService::write($path, $headers, $exportRows);
        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });
        return Response::file($path, true, 'pelanggan_' . date('Ymd-His') . '.csv');
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validated(array $data, bool $create): array
    {
        $normalized = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $raw = $data[$field];
            $normalized[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        if ($create && ($normalized['nama'] ?? null) === null) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Nama pelanggan wajib diisi.', ['nama' => ['Nama pelanggan wajib diisi.']]);
        }
        $rules = [
            'id_pelanggan' => ['nullable', 'string', 'max:100'],
            'nama' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:40'],
            'tarif_daya' => ['nullable', 'string', 'max:30'],
            'daya' => ['nullable', 'string', 'max:30'],
            'nomor_meter' => ['nullable', 'string', 'max:60'],
            'merk_meter' => ['nullable', 'string', 'max:80'],
            'type_meter' => ['nullable', 'string', 'max:80'],
            'nomor_modem' => ['nullable', 'string', 'max:60'],
            'merk_modem' => ['nullable', 'string', 'max:80'],
            'type_modem' => ['nullable', 'string', 'max:80'],
            'gsm' => ['nullable', 'string', 'max:40'],
            'provider' => ['nullable', 'string', 'max:40'],
            'berkas' => ['nullable', 'string', 'max:500'],
            'nomor_box' => ['nullable', 'string', 'max:60'],
            'nomor_urut' => ['nullable', 'string', 'max:60'],
            'kode_box' => ['nullable', 'string', 'max:60'],
            'nomor_map' => ['nullable', 'string', 'max:60'],
            'status' => ['in:aktif,nonaktif'],
            'instansi_id' => ['nullable', 'integer'],
        ];
        if ($create) {
            $rules['nama'] = ['required', 'string', 'max:150'];
        }
        return Validator::make($normalized, $rules, self::MESSAGES)->validate();
    }

    /**
     * @param array<string,mixed> $user
     * @return array<string,mixed>
     */
    private function find(int $id, array $user): array
    {
        $row = Database::fetchOne('SELECT * FROM pelanggans WHERE id = :id AND deleted_at IS NULL LIMIT 1', [':id' => $id]);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Pelanggan tidak ditemukan.');
        }
        if (!ApiAuth::canAccessInstansi($user, (int) $row['instansi_id'])) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses pelanggan instansi ini.');
        }
        return $row;
    }

    /**
     * @return array<string,mixed>
     */
    private function findById(int $id): array
    {
        $row = Database::fetchOne('SELECT * FROM pelanggans WHERE id = :id AND deleted_at IS NULL LIMIT 1', [':id' => $id]);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Pelanggan tidak ditemukan.');
        }
        return $row;
    }

    private function exists(int $instansiId, ?string $idPelanggan, ?int $exceptId = null): bool
    {
        if ($idPelanggan === null || $idPelanggan === '') {
            return false;
        }
        $sql = 'SELECT COUNT(*) FROM pelanggans WHERE instansi_id = :iid AND id_pelanggan = :id AND deleted_at IS NULL';
        $params = [':iid' => $instansiId, ':id' => $idPelanggan];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :except';
            $params[':except'] = $exceptId;
        }
        return (int) Database::fetchValue($sql, $params) > 0;
    }
}
