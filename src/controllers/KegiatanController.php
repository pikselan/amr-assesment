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
use App\Lib\ExportService;
use App\Lib\KegiatanService;
use App\Lib\Logger;
use App\Lib\Pagination;
use App\Lib\UploadService;
use App\Lib\Validator;

final class KegiatanController
{
    /** @var array<int,string> */
    private const FIELDS = [
        'instansi_id',
        'pelanggan_id',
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

    /** @var array<string,array<string,string>> */
    private const MESSAGES = [
        'pelanggan_id' => ['required' => 'Pelanggan wajib dipilih.'],
        'kegiatan_id' => ['in' => 'Jenis kegiatan tidak valid.'],
        'tanggal_kegiatan' => ['required' => 'Tanggal kegiatan wajib diisi.'],
        'petugas_id' => ['in' => 'Petugas tidak valid.'],
        'cosphi' => ['between' => 'Cosphi harus antara 0 dan 1.'],
        'pergantian_modem' => ['boolean' => 'Status pergantian modem tidak valid.'],
    ];

    public function index(Request $request): Response
    {
        Auth::requirePermission('kegiatan.view');
        $query = $request->query();
        $where = ['d.deleted_at IS NULL'];
        $params = [];
        $scope = $this->scopeInstansi($request);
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
        $jenis = is_string($query['jenis'] ?? null) ? trim((string) $query['jenis']) : '';
        if ($jenis !== '') {
            $where[] = '(k.jenis = :jenis OR d.jenis_kegiatan = :jenis)';
            $params[':jenis'] = $jenis;
        }
        $petugasId = is_scalar($query['petugas_id'] ?? null) && (string) $query['petugas_id'] !== '' ? (int) $query['petugas_id'] : null;
        if ($petugasId !== null) {
            $where[] = 'd.petugas_id = :petugas_id';
            $params[':petugas_id'] = $petugasId;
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
        $pagination = Pagination::fromRequest($query, $total);
        $rows = Database::fetchAll(
            'SELECT d.*, p.nama AS pelanggan_nama, p.id_pelanggan AS p_id_pelanggan, p.nomor_meter AS p_nomor_meter,
                    k.jenis AS jenis_master, u.name AS petugas_nama
             FROM data_kegiatans d
             LEFT JOIN pelanggans p ON p.id = d.pelanggan_id
             LEFT JOIN kegiatans k ON k.id = d.kegiatan_id
             LEFT JOIN users u ON u.id = d.petugas_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY d.tanggal_kegiatan DESC, d.id DESC
             LIMIT ' . $pagination->limit() . ' OFFSET ' . $pagination->offset(),
            $params
        );

        return Response::view('kegiatan/index', [
            'title' => 'Kegiatan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'kegiatan',
            'instansi' => Auth::instansi(),
            'filters' => [
                'search' => $search,
                'pelanggan_id' => $pelangganId,
                'jenis' => $jenis,
                'petugas_id' => $petugasId,
                'from' => $from,
                'to' => $to,
            ],
            'pagination' => $pagination,
            'rows' => $rows,
            'canCreate' => Auth::can('kegiatan.create'),
            'canUpdate' => Auth::can('kegiatan.update'),
            'canDelete' => Auth::can('kegiatan.delete'),
            'canExport' => Auth::can('kegiatan.export'),
        ]);
    }

    public function create(Request $request): Response
    {
        Auth::requirePermission('kegiatan.create');
        $instansiId = $this->instansiForWrite($request, $request->query()['instansi_id'] ?? null);
        $currentUser = Auth::user();
        $role = (string) ($currentUser['role_name'] ?? '');
        $form = [
            'instansi_id' => $instansiId,
            'pelanggan_id' => '',
            'kegiatan_id' => '',
            'jenis_kegiatan' => '',
            'tanggal_kegiatan' => date('Y-m-d\TH:i'),
            'petugas_id' => in_array($role, ['petugas', 'staff'], true) ? (Auth::user_id() ?? '') : '',
            'no_ba' => '',
            'koordinat' => '',
            'pergantian_modem' => 0,
            'kondisi_box' => '',
            'kondisi_meter' => '',
            'kondisi_sr' => '',
            'shuntrip' => '',
            'pembatas' => '',
            'merek_pembatas' => '',
            'ratio_ct' => '',
            'cosphi' => '',
            'arus_pembatas' => '',
            'arus_r' => '',
            'arus_s' => '',
            'arus_t' => '',
            'tegangan_r' => '',
            'tegangan_s' => '',
            'tegangan_t' => '',
            'wbp' => '',
            'lwbp1' => '',
            'lwbp2' => '',
            'total' => '',
            'kvarh' => '',
            'error_kwh' => '',
            'error_ct_r' => '',
            'error_ct_s' => '',
            'error_ct_t' => '',
            'input_tegangan' => '',
            'pintu_luar_atas' => '',
            'pintu_luar_bawah' => '',
            'terminal_kwh' => '',
            'modem' => '',
            'peruntukan' => '',
            'kesimpulan' => '',
            'data_sesudah' => '',
            'data_box' => '',
            'nomor_modem_baru' => '',
            'merk_modem_baru' => '',
            'type_modem_baru' => '',
            'gsm_baru' => '',
            'provider_baru' => '',
        ];
        return Response::view('kegiatan/form', [
            'title' => 'Catat Kegiatan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'kegiatan',
            'form' => $form,
            'customers' => $this->customerOptions($instansiId),
            'types' => $this->typeOptions(),
            'petugas' => $this->petugasOptions($instansiId),
            'instansiOptions' => $this->instansiOptions(),
            'canChooseInstansi' => Auth::isSuperadmin(),
            'errors' => [],
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('kegiatan.create');
        $data = $this->validated($request);
        $instansiId = $this->instansiForWrite($request, $data['instansi_id'] ?? null);
        $uploads = new UploadService();
        $photos = $this->photoInputs($request);
        $id = KegiatanService::insert($instansiId, $data, Auth::user_id() ?? 0, $photos, $uploads, Auth::subsistemId());
        Audit::log('kegiatan.create', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $id]);
        flash('success', 'Kegiatan berhasil dicatat.');
        return Response::redirect('/kegiatan/' . (int) $id);
    }

    public function show(Request $request, string $id): Response
    {
        Auth::requirePermission('kegiatan.view');
        $row = KegiatanService::find((int) $id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        $this->assertAccess($row);
        return Response::view('kegiatan/show', [
            'title' => 'Detail Kegiatan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'kegiatan',
            'kegiatan' => $row,
            'photos' => $this->photoRows($row),
            'canUpdate' => Auth::can('kegiatan.update'),
            'canDelete' => Auth::can('kegiatan.delete'),
            'instansi' => Auth::instansi(),
        ]);
    }

    public function edit(Request $request, string $id): Response
    {
        Auth::requirePermission('kegiatan.update');
        $row = KegiatanService::find((int) $id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        $this->assertAccess($row);
        $form = $this->formData($request, $row);
        return Response::view('kegiatan/form', [
            'title' => 'Ubah Kegiatan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'kegiatan',
            'form' => $form,
            'kegiatan' => $row,
            'customers' => $this->customerOptions((int) $row['instansi_id']),
            'types' => $this->typeOptions(),
            'petugas' => $this->petugasOptions((int) $row['instansi_id']),
            'instansiOptions' => $this->instansiOptions(),
            'canChooseInstansi' => false,
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('kegiatan.update');
        $row = KegiatanService::find((int) $id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        $this->assertAccess($row);
        $data = $this->validated($request);
        $uploads = new UploadService();
        $photos = $this->photoInputs($request);
        KegiatanService::update((int) $id, $data, Auth::user_id() ?? 0, $photos, $uploads, Auth::subsistemId());
        Audit::log('kegiatan.update', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $id]);
        flash('success', 'Data kegiatan berhasil diperbarui.');
        return Response::redirect('/kegiatan/' . (int) $id);
    }

    public function destroy(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('kegiatan.delete');
        $row = KegiatanService::find((int) $id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        $this->assertAccess($row);
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        Database::execute('UPDATE data_kegiatans SET deleted_at = :now, updated_at = :now WHERE id = :id', [
            ':now' => $now,
            ':id' => (int) $id,
        ]);
        Audit::log('kegiatan.delete', ['entity_type' => 'data_kegiatans', 'entity_id' => (int) $id]);
        flash('success', 'Data kegiatan dihapus (soft delete).');
        return Response::redirect('/kegiatan');
    }

    public function export(Request $request): Response
    {
        Auth::requirePermission('kegiatan.export');
        $query = $request->query();
        $where = ['d.deleted_at IS NULL'];
        $params = [];
        $scope = $this->scopeInstansi($request);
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
        $jenis = is_string($query['jenis'] ?? null) ? trim((string) $query['jenis']) : '';
        if ($jenis !== '') {
            $where[] = '(k.jenis = :jenis OR d.jenis_kegiatan = :jenis)';
            $params[':jenis'] = $jenis;
        }
        $pelangganId = is_scalar($query['pelanggan_id'] ?? null) && (string) $query['pelanggan_id'] !== '' ? (int) $query['pelanggan_id'] : null;
        if ($pelangganId !== null) {
            $where[] = 'd.pelanggan_id = :pelanggan_id';
            $params[':pelanggan_id'] = $pelangganId;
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
        $instansiKode = $scope === null ? 'semua' : 'instansi-' . $scope;
        $suffix = ($from !== '' ? '_' . $from : '') . ($to !== '' ? '_' . $to : '');
        $path = $directory . '/kegiatan_' . $instansiKode . $suffix . '_' . date('Ymd-His') . '.csv';
        ExportService::write($path, $headers, $exportRows);
        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });
        $name = 'kegiatan_' . $instansiKode . $suffix . '_' . date('Ymd-His') . '.csv';
        return Response::file($path, true, $name);
    }

    /**
     * @return array<string,mixed>
     */
    private function find(int $id): array
    {
        $row = KegiatanService::find($id);
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }
        $this->assertAccess($row);
        return $row;
    }

    private function assertAccess(array $row): void
    {
        if (!Auth::canAccessInstansi((int) $row['instansi_id'])) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses kegiatan instansi ini.');
        }
    }

    private function scopeInstansi(Request $request): ?int
    {
        if (Auth::isSuperadmin()) {
            $raw = $request->query()['instansi_id'] ?? null;
            if (is_scalar($raw) && (string) $raw !== '') {
                return (int) $raw;
            }
            return null;
        }
        return Auth::instansiId();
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
     * @return array<int,array<string,mixed>>
     */
    private function instansiOptions(): array
    {
        return Database::fetchAll('SELECT id, nama FROM instansi WHERE status = \'aktif\' ORDER BY urutan, nama');
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function customerOptions(int $instansiId): array
    {
        return Database::fetchAll(
            'SELECT id, nama, nomor_meter FROM pelanggans WHERE instansi_id = :iid AND deleted_at IS NULL ORDER BY nama',
            [':iid' => $instansiId]
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function typeOptions(): array
    {
        return Database::fetchAll(
            'SELECT id, jenis FROM kegiatans WHERE is_active = 1 AND deleted_at IS NULL ORDER BY urutan, jenis'
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function petugasOptions(int $instansiId): array
    {
        return Database::fetchAll(
            "SELECT u.id, u.name, u.email FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.instansi_id = :iid AND u.status = 'aktif' AND r.name IN ('petugas', 'staff')
             ORDER BY u.name",
            [':iid' => $instansiId]
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function photoRows(array $row): array
    {
        $photos = [];
        foreach (KegiatanService::PHOTO_FIELDS as $field) {
            $path = self::clean($row[$field] ?? null);
            if ($path !== null) {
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
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $raw = $request->input($field);
            $data[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        if (is_string($data['tanggal_kegiatan'] ?? null)) {
            $data['tanggal_kegiatan'] = str_replace('T', ' ', $data['tanggal_kegiatan']);
        }
        $data['pergantian_modem'] = (int) filter_var($request->input('pergantian_modem') ?? 0, FILTER_VALIDATE_BOOLEAN);

        $rules = [
            'instansi_id' => ['nullable', 'integer'],
            'pelanggan_id' => ['required', 'integer'],
            'kegiatan_id' => ['nullable', 'integer'],
            'jenis_kegiatan' => ['nullable', 'string', 'max:255'],
            'tanggal_kegiatan' => ['required', 'datetime'],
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
        return Validator::make($data, $rules, self::MESSAGES)->validate();
    }

    /**
     * @param array<string,mixed> $source
     * @return array<string,mixed>
     */
    private function formData(Request $request, array $source): array
    {
        $form = [];
        foreach (self::FIELDS as $field) {
            $value = $request->input($field);
            $form[$field] = is_scalar($value) && (string) $value !== ''
                ? (string) $value
                : ($source[$field] ?? '');
        }
        $form['instansi_id'] = $source['instansi_id'] ?? $request->input('instansi_id') ?? Auth::instansiId() ?? '';
        $form['pergantian_modem'] = (int) ($request->input('pergantian_modem') ?? ($source['pergantian_modem'] ?? 0));
        return $form;
    }

    private static function clean(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
