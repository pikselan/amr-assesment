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
use App\Lib\Pagination;
use App\Lib\Logger;
use App\Lib\PelangganImport;
use App\Lib\Validator;

final class PelangganController
{
    /**
     * @return array<string,string>
     */
    private const MESSAGES = [
        'id_pelanggan' => ['max' => 'ID pelanggan maksimal 100 karakter.'],
        'nama' => ['required' => 'Nama pelanggan wajib diisi.', 'max' => 'Nama pelanggan maksimal 150 karakter.'],
        'telepon' => ['max' => 'Nomor telepon maksimal 40 karakter.'],
        'nomor_meter' => ['max' => 'Nomor meter maksimal 60 karakter.'],
        'status' => ['in' => 'Status tidak valid.'],
    ];

    public function index(Request $request): Response
    {
        Auth::requirePermission('pelanggan.view');
        $instansiId = $this->scopeInstansi($request);
        $query = $request->query();
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        $status = is_string($query['status'] ?? null) ? trim((string) $query['status']) : '';
        $tarif = is_string($query['tarif'] ?? null) ? trim((string) $query['tarif']) : '';

        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($instansiId !== null) {
            $where[] = 'p.instansi_id = :iid';
            $params[':iid'] = $instansiId;
        }
        if ($search !== '') {
            $where[] = '(p.id_pelanggan LIKE :search OR p.nama LIKE :search OR p.alamat LIKE :search OR p.nomor_meter LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if ($status !== '') {
            $where[] = 'p.status = :status';
            $params[':status'] = $status;
        }
        if ($tarif !== '') {
            $where[] = 'p.tarif_daya = :tarif';
            $params[':tarif'] = $tarif;
        }

        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM pelanggans p WHERE ' . implode(' AND ', $where), $params);
        $pagination = Pagination::fromRequest($query, $total);
        $rows = Database::fetchAll(
            'SELECT p.*, i.nama AS instansi_nama
             FROM pelanggans p LEFT JOIN instansi i ON i.id = p.instansi_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.nama ASC
             LIMIT ' . $pagination->limit() . ' OFFSET ' . $pagination->offset(),
            $params
        );

        return Response::view('pelanggan/index', [
            'title' => 'Pelanggan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'pelanggan',
            'instansi' => Auth::instansi(),
            'filters' => ['search' => $search, 'status' => $status, 'tarif' => $tarif],
            'pagination' => $pagination,
            'rows' => $rows,
            'canCreate' => Auth::can('pelanggan.create'),
            'canImport' => Auth::can('pelanggan.import'),
            'canExport' => Auth::can('pelanggan.export'),
            'canUpdate' => Auth::can('pelanggan.update'),
            'canDelete' => Auth::can('pelanggan.delete'),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        Auth::requirePermission('pelanggan.view');
        $pelanggan = $this->find((int) $id);
        $kegiatan = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM data_kegiatans WHERE pelanggan_id = :id AND deleted_at IS NULL',
            [':id' => (int) $id]
        );
        return Response::view('pelanggan/show', [
            'title' => 'Detail Pelanggan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'pelanggan',
            'pelanggan' => $pelanggan,
            'kegiatan' => $kegiatan,
            'instansi' => Auth::instansi(),
        ]);
    }

    public function create(Request $request): Response
    {
        Auth::requirePermission('pelanggan.create');
        $form = $this->formData($request);
        return Response::view('pelanggan/form', [
            'title' => 'Tambah Pelanggan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'pelanggan',
            'form' => $form,
            'instansiOptions' => $this->instansiOptions(),
            'canChooseInstansi' => Auth::isSuperadmin(),
            'errors' => [],
        ]);
    }

    public function store(Request $request): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('pelanggan.create');
        $data = $this->validated($request);
        $instansiId = $this->instansiForWrite($request, $request->input('instansi_id'));
        if ($this->exists($instansiId, $data['id_pelanggan'] ?? null)) {
            throw new HttpException(409, 'DUPLICATE', 'ID pelanggan sudah digunakan pada instansi ini.');
        }

        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $actor = Auth::user_id();
        $newId = Database::insert(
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
                ':actor' => $actor,
                ':created' => $now,
                ':updated' => $now,
            ]
        );
        Audit::log('pelanggan.create', ['entity_type' => 'pelanggan', 'entity_id' => (int) $newId]);
        flash('success', 'Pelanggan berhasil ditambahkan.');
        return Response::redirect('/pelanggan');
    }

    public function edit(Request $request, string $id): Response
    {
        Auth::requirePermission('pelanggan.update');
        $pelanggan = $this->find((int) $id);
        $form = $this->formData($request, $pelanggan);
        return Response::view('pelanggan/form', [
            'title' => 'Ubah Pelanggan — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'pelanggan',
            'form' => $form,
            'pelanggan' => $pelanggan,
            'instansiOptions' => $this->instansiOptions(),
            'canChooseInstansi' => Auth::isSuperadmin(),
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('pelanggan.update');
        $pelanggan = $this->find((int) $id);
        $data = $this->validated($request);
        $instansiId = (int) $pelanggan['instansi_id'];
        $newId = $data['id_pelanggan'] ?? null;
        if ($newId !== null && $newId !== '' && $this->exists($instansiId, (string) $newId, (int) $id)) {
            throw new HttpException(409, 'DUPLICATE', 'ID pelanggan sudah digunakan pada instansi ini.');
        }

        $fields = [];
        $params = [];
        foreach (['nama', 'alamat', 'telepon', 'tarif_daya', 'daya', 'nomor_meter', 'merk_meter', 'type_meter', 'nomor_modem', 'merk_modem', 'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut', 'kode_box', 'nomor_map', 'status'] as $field) {
            $fields[] = $field . ' = :' . $field;
            $params[':' . $field] = $data[$field] ?? null;
        }
        $fields[] = 'updated_by = :actor';
        $fields[] = 'updated_at = :now';
        $params[':status'] = $data['status'] ?? $pelanggan['status'];
        $params[':actor'] = Auth::user_id();
        $params[':now'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $params[':id'] = (int) $id;
        Database::execute('UPDATE pelanggans SET ' . implode(', ', $fields) . ' WHERE id = :id', $params);
        Audit::log('pelanggan.update', ['entity_type' => 'pelanggan', 'entity_id' => (int) $id]);
        flash('success', 'Data pelanggan berhasil diperbarui.');
        return Response::redirect('/pelanggan');
    }

    public function destroy(Request $request, string $id): Response
    {
        Csrf::verify($request->input('csrf_token'));
        Auth::requirePermission('pelanggan.delete');
        $pelanggan = $this->find((int) $id);
        Database::execute('UPDATE pelanggans SET deleted_at = :now, updated_by = :actor WHERE id = :id', [
            ':now' => (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            ':actor' => Auth::user_id(),
            ':id' => (int) $id,
        ]);
        Audit::log('pelanggan.delete', ['entity_type' => 'pelanggan', 'entity_id' => (int) $id]);
        flash('success', 'Pelanggan telah dihapus (soft delete).');
        return Response::redirect('/pelanggan');
    }

    public function import(Request $request): Response
    {
        Auth::requirePermission('pelanggan.import');
        if ($request->method() === 'GET') {
            return Response::view('pelanggan/import', [
                'title' => 'Impor Pelanggan — ' . Config::get('app.name', 'AMR Lisna'),
                'currentPage' => 'pelanggan',
                'instansi' => Auth::instansi(),
            ]);
        }
        Csrf::verify($request->input('csrf_token'));

        $file = $request->file('file');
        if ($file === null || !$file->isValid()) {
            flash('error', $file === null ? 'File CSV tidak diupload.' : $file->errorMessage());
            return Response::redirect('/pelanggan/import');
        }
        $extension = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'txt'], true)) {
            flash('error', 'Format file harus CSV (.csv) atau teks (.txt).');
            return Response::redirect('/pelanggan/import');
        }
        if ($file->size > PelangganImport::MAX_BYTES) {
            flash('error', 'File terlalu besar (maksimal 20 MB).');
            return Response::redirect('/pelanggan/import');
        }

        $mode = (string) $request->input('mode', 'upsert');
        if (!in_array($mode, ['upsert', 'insert'], true)) {
            $mode = 'upsert';
        }
        $instansiId = Auth::instansiId();
        if ($instansiId === null) {
            flash('warning', 'Pilih instansi terlebih dahulu sebelum mengimpor pelanggan.');
            return Response::redirect('/instansi');
        }
        try {
            $result = PelangganImport::import($file->tmpName, $instansiId, Auth::user_id() ?? 0, $mode);
        } catch (Throwable $exception) {
            Logger::error('Impor pelanggan gagal.', ['message' => $exception->getMessage()]);
            flash('error', 'Impor pelanggan gagal. Lihat log aplikasi untuk detail.');
            return Response::redirect('/pelanggan/import');
        }

        Audit::log('pelanggan.import', ['entity_type' => 'pelanggan', 'new_values' => [
            'total' => $result['total'],
            'inserted' => $result['inserted'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
        ]]);
        $summary = $result['total'] . ' baris dibaca: ' . $result['inserted'] . ' ditambahkan, ' . $result['updated'] . ' diperbarui';
        if ($result['skipped'] > 0) {
            $summary .= ', ' . $result['skipped'] . ' dilewati';
        }
        if ($result['errors'] !== []) {
            Logger::error('Impor pelanggan — baris bermasalah.', $result['errors']);
            flash('warning', $summary . '. Rincian baris gagal dicatat di log aplikasi.');
        } else {
            flash('success', $summary . '.');
        }
        return Response::redirect('/pelanggan');
    }

    public function export(Request $request): Response
    {
        Auth::requirePermission('pelanggan.export');
        $instansiId = $this->scopeInstansi($request);
        $query = $request->query();
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($instansiId !== null) {
            $where[] = 'p.instansi_id = :iid';
            $params[':iid'] = $instansiId;
        }
        $search = is_string($query['search'] ?? null) ? trim((string) $query['search']) : '';
        if ($search !== '') {
            $where[] = '(p.id_pelanggan LIKE :search OR p.nama LIKE :search OR p.nomor_meter LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        $rows = Database::fetchAll(
            'SELECT p.*, i.nama AS instansi_nama
             FROM pelanggans p LEFT JOIN instansi i ON i.id = p.instansi_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.nama ASC',
            $params
        );
        $includeInstansi = $instansiId === null;
        $headers = ExportService::customerHeaders($includeInstansi);
        $number = 0;
        $exportRows = [];
        foreach ($rows as $row) {
            $number++;
            $exportRows[] = ExportService::customerRow($row, $number, $includeInstansi);
        }

        $directory = dirname(__DIR__, 2) . '/storage/exports';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new HttpException(500, 'EXPORT_FAILED', 'Direktori ekspor tidak dapat dibuat.');
        }
        $instansiKode = $instansiId === null ? 'semua' : 'instansi-' . (int) $instansiId;
        $path = $directory . '/pelanggan_' . $instansiKode . '_' . date('Ymd-His') . '.csv';
        ExportService::write($path, $headers, $exportRows);
        register_shutdown_function(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });
        return Response::file($path, true, 'pelanggan_' . date('Ymd-His') . '.csv');
    }

    /**
     * @return array<string,mixed>
     */
    private function find(int $id): array
    {
        $row = Database::fetchOne(
            'SELECT p.*, i.nama AS instansi_nama FROM pelanggans p LEFT JOIN instansi i ON i.id = p.instansi_id WHERE p.id = :id AND p.deleted_at IS NULL LIMIT 1',
            [':id' => $id]
        );
        if ($row === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Pelanggan tidak ditemukan.');
        }
        if (!Auth::canAccessInstansi((int) $row['instansi_id'])) {
            throw new HttpException(403, 'FORBIDDEN', 'Anda tidak dapat mengakses pelanggan instansi ini.');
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

    /**
     * @return array<string,mixed>
     */
    private function validated(Request $request): array
    {
        $data = [];
        foreach (['id_pelanggan', 'nama', 'alamat', 'telepon', 'tarif_daya', 'daya', 'nomor_meter', 'merk_meter', 'type_meter', 'nomor_modem', 'merk_modem', 'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut', 'kode_box', 'nomor_map', 'status'] as $field) {
            $raw = $request->input($field);
            $data[$field] = is_scalar($raw) && (string) $raw !== '' ? trim((string) $raw) : null;
        }
        $rules = [
            'nama' => ['required', 'string', 'max:150'],
            'id_pelanggan' => ['nullable', 'string', 'max:100'],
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
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ];
        return Validator::make($data, $rules, self::MESSAGES)->validate();
    }

    /**
     * @return array<string,string|null>
     */
    private function formData(Request $request, ?array $pelanggan = null): array
    {
        $source = $pelanggan ?? [];
        $form = [];
        foreach (['id_pelanggan', 'nama', 'alamat', 'telepon', 'tarif_daya', 'daya', 'nomor_meter', 'merk_meter', 'type_meter', 'nomor_modem', 'merk_modem', 'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut', 'kode_box', 'nomor_map', 'status'] as $field) {
            $value = $request->input($field);
            $form[$field] = is_scalar($value) && (string) $value !== '' ? (string) $value : ($source[$field] ?? '');
        }
        $form['instansi_id'] = $source['instansi_id'] ?? $request->input('instansi_id') ?? Auth::instansiId() ?? '';
        return $form;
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
            return Auth::instansiId() ?? (int) Database::fetchValue('SELECT MIN(id) FROM instansi WHERE status = \'aktif\'');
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
}
