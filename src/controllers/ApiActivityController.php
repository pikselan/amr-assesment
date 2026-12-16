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
use App\Lib\KegiatanService;
use App\Lib\Logger;
use App\Lib\UploadService;
use App\Lib\Validator;

use Throwable;

final class ApiActivityController
{
    /** @var array<int,string> */
    private const FIELDS = [
        'instansi_id',
        'pelanggan_id',
        'id_pelanggan',
        'kegiatan_id',
        'jenis_kegiatan',
        'tanggal_kegiatan',
        'petugas_id',
        'no_ba',
        'koordinat',
        'kondisi_box',
        'kondisi_meter',
        'kondisi_sr',
        'shuntrip',
        'pembatas',
        'merek_pembatas',
        'ratio_ct',
        'cosphi',
        'arus_pembatas',
        'arus_r',
        'arus_s',
        'arus_t',
        'tegangan_r',
        'tegangan_s',
        'tegangan_t',
        'wbp',
        'lwbp1',
        'lwbp2',
        'total',
        'kvarh',
        'error_kwh',
        'error_ct_r',
        'error_ct_s',
        'error_ct_t',
        'input_tegangan',
        'pintu_luar_atas',
        'pintu_luar_bawah',
        'terminal_kwh',
        'modem',
        'peruntukan',
        'kesimpulan',
        'data_sesudah',
        'data_box',
        'pergantian_modem',
        'nomor_modem_baru',
        'merk_modem_baru',
        'type_modem_baru',
        'gsm_baru',
        'provider_baru',
    ];

    /**
     * @var array<string,array<string,string>>
     */
    private const MESSAGES = [
        'pelanggan_id' => ['required' => 'Pelanggan wajib dipilih.'],
        'tanggal_kegiatan' => ['required' => 'Tanggal kegiatan wajib diisi.'],
        'cosphi' => ['between' => 'Cosphi harus antara 0 dan 1.'],
        'pergantian_modem' => ['boolean' => 'Status pergantian modem tidak valid.'],
    ];

    public function list(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat kegiatan.');
        }
        $query = $request->query();
        $where = ['d.deleted_at IS NULL'];
        $params = [];
        $scope = ApiAuth::scopeInstansi($user, $request);
        if ($scope !== null) {
            $where[] = 'd.instansi_id = :iid';
            $params[':iid'] = $scope;
        }
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        if ($search !== '') {
            $where[] = '(d.no_ba LIKE :search OR d.id_pelanggan LIKE :search OR p.nama LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $pelangganId = is_scalar($query['pelanggan_id'] ?? null) && (string) $query['pelanggan_id'] !== '' ? (int) $query['pelanggan_id'] : null;
        if ($pelangganId !== null) {
            $where[] = 'd.pelanggan_id = :pelanggan_id';
            $params[':pelanggan_id'] = $pelangganId;
        }
        $jenis = is_string($query['jenis_kegiatan'] ?? null) ? trim((string) $query['jenis_kegiatan']) : '';
        if ($jenis !== '') {
            $where[] = '(k.jenis = :jenis OR d.jenis_kegiatan = :jenis)';
            $params[':jenis'] = $jenis;
        }
        $petugasId = is_scalar($query['petugas_id'] ?? null) && (string) $query['petugas_id'] !== '' ? (int) $query['petugas_id'] : null;
        if ($petugasId !== null) {
            $where[] = 'd.petugas_id = :petugas_id';
            $params[':petugas_id'] = $petugasId;
        }
        $noBa = is_string($query['no_ba'] ?? null) ? trim((string) $query['no_ba']) : '';
        if ($noBa !== '') {
            $where[] = 'd.no_ba LIKE :no_ba';
            $params[':no_ba'] = '%' . $noBa . '%';
        }
        $from = is_string($query['from'] ?? null) ? trim((string) $query['from']) : '';
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $where[] = 'd.tanggal_kegiatan >= :from';
            $params[':from'] = $from . ' 00:00:00';
        }
        $to = is_string($query['to'] ?? null) ? trim((string) $query['to']) : '';
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $where[] = 'd.tanggal_kegiatan <= :to';
            $params[':to'] = $to . ' 23:59:59';
        }

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM data_kegiatans d LEFT JOIN pelanggans p ON p.id = d.pelanggan_id LEFT JOIN kegiatans k ON k.id = d.kegiatan_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? 25);
        $perPage = max(1, min(100, $perPage ?: 25));
        $rows = Database::fetchAll(
            'SELECT d.*, p.nama AS pelanggan_nama, p.id_pelanggan AS p_id_pelanggan, p.nomor_meter AS p_nomor_meter,
                    k.jenis AS jenis_master, u.name AS petugas_nama
             FROM data_kegiatans d
             LEFT JOIN pelanggans p ON p.id = d.pelanggan_id
             LEFT JOIN kegiatans k ON k.id = d.kegiatan_id
             LEFT JOIN users u ON u.id = d.petugas_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY d.tanggal_kegiatan DESC, d.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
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
        if (!ApiAuth::can($user, 'kegiatan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat kegiatan.');
        }
        return ApiResponse::success($this->showData((int) $id, $user));
    }

    public function store(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.create')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mencatat kegiatan.');
        }
        $data = $this->validated($request->jsonBody(), true);
        $instansiId = ApiAuth::instansiForWrite($user, $data['instansi_id'] ?? null);
        $photos = $this->photoInputs($request);
        $id = KegiatanService::insert(
            $instansiId,
            $data,
            (int) $user['id'],
            $photos,
            new UploadService(),
            null
        );
        Audit::log('kegiatan.create', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $id]);
        return ApiResponse::success($this->showData($id, $user), [], 201);
    }

    public function update(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.update')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengubah kegiatan.');
        }
        $row = $this->showData((int) $id, $user);
        $data = $this->validated($request->jsonBody(), false);
        $photos = $this->photoInputs($request);
        KegiatanService::update(
            (int) $id,
            $data,
            (int) $user['id'],
            $photos,
            new UploadService(),
            null
        );
        Audit::log('kegiatan.update', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $id]);
        return ApiResponse::success($this->showData((int) $id, $user));
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.delete')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin menghapus kegiatan.');
        }
        $row = $this->showData((int) $id, $user);
        Database::execute('UPDATE data_kegiatans SET deleted_at = :now, updated_at = :now WHERE id = :id', [
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':id' => (int) $row['id'],
        ]);
        Audit::log('kegiatan.delete', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $row['id']]);
        return Response::noContent();
    }

    public function uploadPhoto(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.update')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengubah kegiatan.');
        }
        $row = $this->showData((int) $id, $user);
        $field = is_string($request->input('field') ?? null) ? $request->input('field') : 'foto_1';
        if (!in_array($field, KegiatanService::PHOTO_FIELDS, true)) {
            return ApiResponse::error('VALIDATION_ERROR', 'Nama kolom foto tidak valid.', ['field' => ['Pilih salah satu kolom foto.']], 422);
        }
        $file = $request->file('photo') ?? $request->file($field);
        if ($file === null || !$file->isValid()) {
            return ApiResponse::error('VALIDATION_ERROR', 'File foto wajib diupload.', ['photo' => ['File foto wajib diupload.']], 422);
        }
        $uploads = new UploadService();
        try {
            $stored = $uploads->store($file, 'kegiatan', (int) $id, 'kegiatan');
        } catch (Throwable $exception) {
            return ApiResponse::error('UPLOAD_FAILED', $exception->getMessage(), [], 422);
        }
        $oldPath = (string) ($row[$field] ?? '');
        try {
            Database::execute('UPDATE data_kegiatans SET ' . $field . ' = :path, updated_at = :now WHERE id = :id', [
                ':path' => $stored->storedPath,
                ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
                ':id' => (int) $id,
            ]);
        } catch (Throwable $exception) {
            try {
                $uploads->delete($stored);
            } catch (Throwable) {
            }
            throw $exception;
        }
        if ($oldPath !== '' && $oldPath !== $stored->storedPath) {
            try {
                $uploads->delete($oldPath);
            } catch (Throwable) {
            }
        }
        try {
            KegiatanService::attachPhoto($field, $stored, (int) $id, (int) $user['id']);
        } catch (Throwable $exception) {
            Logger::error('Gagal mencatat attachment foto API.', ['entity_id' => (int) $id, 'message' => $exception->getMessage()]);
        }
        return ApiResponse::success([
            'field' => $field,
            'path' => $stored->storedPath,
            'url' => upload_url($stored->storedPath),
        ]);
    }

    public function photos(Request $request, string $id): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat foto kegiatan.');
        }
        $row = $this->showData((int) $id, $user);
        $photos = [];
        foreach (KegiatanService::PHOTO_FIELDS as $field) {
            $path = (string) ($row[$field] ?? '');
            if ($path !== '') {
                $photos[] = ['field' => $field, 'path' => $path, 'url' => upload_url($path)];
            }
        }
        return ApiResponse::success($photos);
    }

    public function export(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.export')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin mengekspor kegiatan.');
        }
        $query = $request->query();
        $where = ['d.deleted_at IS NULL'];
        $params = [];
        $scope = ApiAuth::scopeInstansi($user, $request);
        if ($scope !== null) {
            $where[] = 'd.instansi_id = :iid';
            $params[':iid'] = $scope;
        }
        $from = is_string($query['from'] ?? null) ? trim((string) $query['from']) : '';
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $where[] = 'd.tanggal_kegiatan >= :from';
            $params[':from'] = $from . ' 00:00:00';
        }
        $to = is_string($query['to'] ?? null) ? trim((string) $query['to']) : '';
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $where[] = 'd.tanggal_kegiatan <= :to';
            $params[':to'] = $to . ' 23:59:59';
        }
        $rows = Database::fetchAll(
            'SELECT d.*, p.nama AS p_nama, p.alamat AS p_alamat, p.id_pelanggan AS p_id_pelanggan,
                    p.nomor_meter AS p_nomor_meter, p.merk_meter AS p_merk_meter, p.type_meter AS p_type_meter,
                    p.tarif_daya AS p_tarif_daya, p.daya AS p_daya, p.telepon AS p_telepon,
                    k.jenis AS jenis_master, u.name AS petugas_nama
             FROM data_kegiatans d
             LEFT JOIN pelanggans p ON p.id = d.pelanggan_id
             LEFT JOIN kegiatans k ON k.id = d.kegiatan_id
             LEFT JOIN users u ON u.id = d.petugas_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY d.tanggal_kegiatan DESC, d.id DESC',
            $params
        );
        $headers = ExportService::activityHeaders();
        $exportRows = [];
        $number = 0;
        foreach ($rows as $row) {
            $number++;
            $exportRows[] = ExportService::activityRow($row, $number);
        }
        $directory = dirname(__DIR__, 2) . '/storage/exports';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new HttpException(500, 'EXPORT_FAILED', 'Direktori ekspor tidak dapat dibuat.');
        }
        $suffix = ($from !== '' ? '_' . $from : '') . ($to !== '' ? '_' . $to : '');
        $path = $directory . '/kegiatan_api_' . ($scope ?? 'semua') . $suffix . '_' . date('Ymd-His') . '.csv';
        ExportService::write($path, $headers, $exportRows);
        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });
        return Response::file($path, true, 'kegiatan_' . ($scope ?? 'semua') . $suffix . '_' . date('Ymd-His') . '.csv');
    }

    public function types(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan_jenis.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat jenis kegiatan.');
        }
        $rows = Database::fetchAll(
            'SELECT id, jenis FROM kegiatans WHERE is_active = 1 AND deleted_at IS NULL ORDER BY urutan, jenis'
        );
        return ApiResponse::success($rows);
    }

    public function staff(Request $request): Response
    {
        $user = ApiAuth::authenticate($request);
        if (!ApiAuth::can($user, 'kegiatan.view')) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak memiliki izin melihat petugas.');
        }
        $scope = ApiAuth::scopeInstansi($user, $request);
        if ($scope !== null) {
            $rows = Database::fetchAll(
                "SELECT u.id, u.name, u.email FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.instansi_id = :iid AND u.status = 'aktif' AND r.name IN ('petugas', 'staff')
                 ORDER BY u.name",
                [':iid' => $scope]
            );
        } else {
            $rows = Database::fetchAll(
                "SELECT u.*, r.name AS role_name, i.nama AS instansi_nama FROM users u
                 JOIN roles r ON r.id = u.role_id LEFT JOIN instansi i ON i.id = u.instansi_id
                 WHERE u.status = 'aktif' AND r.name IN ('petugas', 'staff')
                 ORDER BY u.name"
            );
        }
        return ApiResponse::success($rows);
    }

    /**
     * @param array<string,mixed> $user
     * @return array<string,mixed>
     */
    private function showData(int $id, array $user): array
    {
        $row = KegiatanService::find($id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        if (!ApiAuth::canAccessInstansi($user, (int) $row['instansi_id'])) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses kegiatan instansi ini.');
        }
        $row['photos'] = $this->photoRows($row);
        return $row;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function photoRows(array $row): array
    {
        $photos = [];
        foreach (KegiatanService::PHOTO_FIELDS as $field) {
            $path = (string) ($row[$field] ?? '');
            if ($path !== '') {
                $photos[$field] = ['path' => $path, 'url' => upload_url($path)];
            }
        }
        return $photos;
    }

    /**
     * @return array<string,UploadedFile>
     */
    private function photoInputs(Request $request): array
    {
        $photos = [];
        foreach (KegiatanService::PHOTO_FIELDS as $field) {
            $file = $request->file($field);
            if ($file !== null) {
                $photos[$field] = $file;
            }
        }
        return $photos;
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

        if (array_key_exists('jenis_kegiatan', $normalized)
            && is_string($normalized['jenis_kegiatan'])
            && ctype_digit($normalized['jenis_kegiatan'])) {
            $normalized['kegiatan_id'] = (int) $normalized['jenis_kegiatan'];
            $normalized['jenis_kegiatan'] = null;
        }
        if (array_key_exists('tanggal_kegiatan', $normalized) && is_string($normalized['tanggal_kegiatan'])) {
            $normalized['tanggal_kegiatan'] = str_replace('T', ' ', $normalized['tanggal_kegiatan']);
        }
        if (array_key_exists('pergantian_modem', $data)) {
            $normalized['pergantian_modem'] = (int) filter_var($data['pergantian_modem'], FILTER_VALIDATE_BOOLEAN);
        }

        if ($create) {
            if (($normalized['pelanggan_id'] ?? null) === null && ($normalized['id_pelanggan'] ?? null) === null) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Pelanggan wajib dipilih.', [
                    'pelanggan_id' => ['Pelanggan wajib dipilih.'],
                ]);
            }
            if (($normalized['kegiatan_id'] ?? null) === null && ($normalized['jenis_kegiatan'] ?? null) === null) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Jenis kegiatan wajib dipilih.', [
                    'kegiatan_id' => ['Jenis kegiatan wajib dipilih.'],
                ]);
            }
            if ($normalized['tanggal_kegiatan'] === null) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Tanggal kegiatan wajib diisi.', [
                    'tanggal_kegiatan' => ['Tanggal kegiatan wajib diisi.'],
                ]);
            }
        }

        $rules = [
            'instansi_id' => ['nullable', 'integer'],
            'pelanggan_id' => ['nullable', 'integer'],
            'id_pelanggan' => ['nullable', 'string', 'max:100'],
            'kegiatan_id' => ['nullable', 'integer'],
            'jenis_kegiatan' => ['nullable', 'string', 'max:255'],
            'tanggal_kegiatan' => ['nullable', 'datetime'],
            'petugas_id' => ['nullable', 'integer'],
            'no_ba' => ['nullable', 'string', 'max:60'],
            'koordinat' => ['nullable', 'string', 'max:500'],
            'kondisi_box' => ['nullable', 'string', 'max:255'],
            'kondisi_meter' => ['nullable', 'string', 'max:255'],
            'kondisi_sr' => ['nullable', 'string', 'max:100'],
            'shuntrip' => ['nullable', 'string', 'max:255'],
            'pembatas' => ['nullable', 'string', 'max:255'],
            'merek_pembatas' => ['nullable', 'string', 'max:80'],
            'ratio_ct' => ['nullable', 'string', 'max:60'],
            'cosphi' => ['nullable', 'numeric', 'between:0,1'],
            'arus_pembatas' => ['nullable', 'numeric'],
            'arus_r' => ['nullable', 'numeric'],
            'arus_s' => ['nullable', 'numeric'],
            'arus_t' => ['nullable', 'numeric'],
            'tegangan_r' => ['nullable', 'numeric'],
            'tegangan_s' => ['nullable', 'numeric'],
            'tegangan_t' => ['nullable', 'numeric'],
            'wbp' => ['nullable', 'numeric'],
            'lwbp1' => ['nullable', 'numeric'],
            'lwbp2' => ['nullable', 'numeric'],
            'total' => ['nullable', 'numeric'],
            'kvarh' => ['nullable', 'numeric'],
            'error_kwh' => ['nullable', 'numeric'],
            'error_ct_r' => ['nullable', 'numeric'],
            'error_ct_s' => ['nullable', 'numeric'],
            'error_ct_t' => ['nullable', 'numeric'],
            'input_tegangan' => ['nullable', 'string', 'max:100'],
            'pintu_luar_atas' => ['nullable', 'string', 'max:255'],
            'pintu_luar_bawah' => ['nullable', 'string', 'max:255'],
            'terminal_kwh' => ['nullable', 'string', 'max:255'],
            'modem' => ['nullable', 'string', 'max:255'],
            'peruntukan' => ['nullable', 'string'],
            'kesimpulan' => ['nullable', 'string'],
            'data_sesudah' => ['nullable', 'string', 'max:255'],
            'data_box' => ['nullable', 'string', 'max:255'],
            'pergantian_modem' => ['boolean'],
            'nomor_modem_baru' => ['nullable', 'string', 'max:60'],
            'merk_modem_baru' => ['nullable', 'string', 'max:80'],
            'type_modem_baru' => ['nullable', 'string', 'max:80'],
            'gsm_baru' => ['nullable', 'string', 'max:40'],
            'provider_baru' => ['nullable', 'string', 'max:40'],
        ];
        return Validator::make($normalized, $rules, self::MESSAGES)->validate();
    }
}
