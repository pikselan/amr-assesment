<?php
declare(strict_types=1);

namespace App\Lib;

use App\Database\Database;
use App\Http\HttpException;
use App\Lib\Logger;
use App\Lib\UploadService;
use App\Lib\UploadedFile;
use Throwable;

/**
 * Operasi inti data kegiatan. Web controller dan API controller
 * memakai service ini agar aturan validasi silang-modul tetap seragam.
 */
final class KegiatanService
{
    public const PHOTO_FIELDS = [
        'foto_kwh',
        'foto_mcb',
        'foto_box_app',
        'foto_modem',
        'foto_ba',
        'foto_bangunan',
        'foto_1',
        'foto_2',
        'foto_3',
        'foto_4',
    ];

    /** @var array<int,string> */
    private const SCALAR_FIELDS = [
        'id_pelanggan',
        'no_ba',
        'koordinat',
        'kondisi_box',
        'kondisi_meter',
        'kondisi_sr',
        'shuntrip',
        'pembatas',
        'merek_pembatas',
        'ratio_ct',
        'pintu_luar_atas',
        'pintu_luar_bawah',
        'terminal_kwh',
        'modem',
        'peruntukan',
        'kesimpulan',
        'input_tegangan',
        'data_sesudah',
        'data_box',
        'nomor_modem_baru',
        'merk_modem_baru',
        'type_modem_baru',
        'gsm_baru',
        'provider_baru',
    ];

    /** @var array<int,string> */
    private const NUMERIC_FIELDS = [
        'arus_pembatas',
        'cosphi',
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
    ];

    private function __construct()
    {
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM data_kegiatans WHERE id = :id AND deleted_at IS NULL LIMIT 1',
            [':id' => $id]
        );
    }

    public static function insert(
        int $instansiId,
        array $data,
        int $actorId,
        array $photos,
        UploadService $uploads,
        ?int $subsistemId = null
    ): int {
        $customer = self::customerFor($instansiId, $data);
        $type = self::typeFor($data);
        $petugas = self::petugasFor($instansiId, $data['petugas_id'] ?? null, $actorId);
        $values = self::buildValues($data, $customer, $type, $petugas, $instansiId, $subsistemId);
        $values['user_id'] = $actorId;
        $stored = self::storePhotos($photos, null, $uploads);

        try {
            $id = Database::insert(self::insertSql(), self::params($values));
        } catch (Throwable $exception) {
            self::removeStored($stored, $uploads);
            throw $exception;
        }
        try {
            self::attachPhotos($stored, $id, $actorId);
        } catch (Throwable $exception) {
            Logger::error('Gagal mencatat attachment foto kegiatan.', ['entity_id' => $id, 'message' => $exception->getMessage()]);
        }
        return $id;
    }

    public static function update(
        int $id,
        array $data,
        int $actorId,
        array $photos,
        UploadService $uploads,
        ?int $subsistemId = null
    ): void {
        $existing = self::find($id);
        if ($existing === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Data kegiatan tidak ditemukan.');
        }

        $instansiId = (int) $existing['instansi_id'];
        $customerData = $data;
        if (!array_key_exists('pelanggan_id', $customerData)
            || $customerData['pelanggan_id'] === null
            || $customerData['pelanggan_id'] === ''
        ) {
            $customerData['pelanggan_id'] = $existing['pelanggan_id'];
        }
        $customer = self::customerFor($instansiId, $customerData);

        $typeData = $data;
        if (!array_key_exists('kegiatan_id', $typeData) && !array_key_exists('jenis_kegiatan', $typeData)) {
            $typeData['kegiatan_id'] = $existing['kegiatan_id'];
        }
        $type = self::typeFor($typeData);
        $petugas = array_key_exists('petugas_id', $data)
            ? self::petugasFor($instansiId, $data['petugas_id'], $actorId)
            : null;

        $merged = array_merge($existing, $data);
        $merged['updated_at'] = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $subsistemId = $subsistemId ?? ($existing['subsistem_id'] ?? null);
        $values = self::buildValues($merged, $customer, $type, $petugas, $instansiId, $subsistemId);
        $stored = self::storePhotos($photos, $id, $uploads);
        $oldPaths = [];

        foreach ($stored as $field => $file) {
            $oldPath = self::clean($existing[$field] ?? null);
            if ($oldPath !== null && $oldPath !== $file->storedPath) {
                $oldPaths[] = $oldPath;
            }
            $values[$field] = $file->storedPath;
        }

        try {
            $fields = array_values(array_diff(array_keys($values), ['id', 'instansi_id', 'created_at']));
            $sql = 'UPDATE data_kegiatans SET ' . implode(', ', array_map(
                static fn (string $field): string => $field . ' = :' . $field,
                $fields
            )) . ' WHERE id = :id';
            $params = [];
            foreach ($fields as $field) {
                $params[':' . $field] = $values[$field];
            }
            $params[':id'] = $id;
            Database::execute($sql, $params);
        } catch (Throwable $exception) {
            self::removeStored($stored, $uploads);
            throw $exception;
        }

        foreach ($oldPaths as $oldPath) {
            self::removeStored([$oldPath], $uploads);
        }
        try {
            self::attachPhotos($stored, $id, $actorId);
        } catch (Throwable $exception) {
            Logger::error('Gagal mencatat attachment foto kegiatan.', ['entity_id' => $id, 'message' => $exception->getMessage()]);
        }
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function buildValues(
        array $data,
        array $customer,
        array $type,
        ?array $petugas,
        int $instansiId,
        ?int $subsistemId = null
    ): array {
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $values = [
            'instansi_id' => $instansiId,
            'subsistem_id' => $subsistemId,
            'petugas_id' => $petugas !== null && !empty($petugas['id'])
                ? (int) $petugas['id']
                : (isset($data['petugas_id']) && $data['petugas_id'] !== null && $data['petugas_id'] !== ''
                    ? (int) $data['petugas_id']
                    : null),
            'pelanggan_id' => (int) $customer['id'],
            'id_pelanggan' => $customer['id_pelanggan'] ?? null,
            'no_ba' => self::clean($data['no_ba'] ?? null),
            'kegiatan_id' => (int) ($type['id'] ?? 0),
            'jenis_kegiatan' => $type['jenis'] ?? self::clean($data['jenis_kegiatan'] ?? null),
            'tanggal_kegiatan' => self::clean($data['tanggal_kegiatan'] ?? null),
            'data_sesudah' => self::clean($data['data_sesudah'] ?? null),
            'koordinat' => self::clean($data['koordinat'] ?? null),
            'nama' => $customer['nama'] ?? null,
            'alamat' => $customer['alamat'] ?? null,
            'nomor_meter' => $customer['nomor_meter'] ?? null,
            'merk_meter' => $customer['merk_meter'] ?? null,
            'type_meter' => $customer['type_meter'] ?? null,
            'gsm' => $customer['gsm'] ?? null,
            'provider' => $customer['provider'] ?? null,
            'nomor_modem' => $customer['nomor_modem'] ?? null,
            'merk_modem' => $customer['merk_modem'] ?? null,
            'type_modem' => $customer['type_modem'] ?? null,
            'tarif_daya' => $customer['tarif_daya'] ?? null,
            'daya' => $customer['daya'] ?? null,
            'telepon_pelanggan' => $customer['telepon'] ?? null,
            'petugas' => $petugas['name'] ?? self::clean($data['petugas'] ?? null),
            'pergantian_modem' => (int) filter_var($data['pergantian_modem'] ?? 0, FILTER_VALIDATE_BOOLEAN),
            'created_at' => self::clean($data['created_at'] ?? null) ?? $now,
            'updated_at' => self::clean($data['updated_at'] ?? null) ?? $now,
        ];

        foreach (self::SCALAR_FIELDS as $field) {
            if (array_key_exists($field, $values)) {
                continue;
            }
            $values[$field] = self::clean($data[$field] ?? null);
        }
        foreach (self::NUMERIC_FIELDS as $field) {
            $values[$field] = self::number($data[$field] ?? null);
        }
        foreach (self::PHOTO_FIELDS as $field) {
            $values[$field] = self::clean($data[$field] ?? null);
        }

        return $values;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private static function customerFor(int $instansiId, array $data): array
    {
        $id = $data['pelanggan_id'] ?? null;
        if ($id !== null && $id !== '') {
            $row = Database::fetchOne(
                'SELECT * FROM pelanggans WHERE id = :id AND instansi_id = :iid AND deleted_at IS NULL LIMIT 1',
                [':id' => (int) $id, ':iid' => $instansiId]
            );
            if ($row !== null) {
                return $row;
            }
        }

        $external = self::clean($data['id_pelanggan'] ?? null);
        if ($external !== null) {
            $row = Database::fetchOne(
                'SELECT * FROM pelanggans WHERE instansi_id = :iid AND id_pelanggan = :id AND deleted_at IS NULL LIMIT 1',
                [':iid' => $instansiId, ':id' => $external]
            );
            if ($row !== null) {
                return $row;
            }
        }

        throw new HttpException(404, 'PELANGGAN_NOT_FOUND', 'Pelanggan tidak ditemukan.');
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private static function typeFor(array $data): array
    {
        $id = (int) ($data['kegiatan_id'] ?? 0);
        if ($id > 0) {
            $row = Database::fetchOne(
                'SELECT * FROM kegiatans WHERE id = :id AND deleted_at IS NULL LIMIT 1',
                [':id' => $id]
            );
            if ($row !== null) {
                return $row;
            }
            throw new HttpException(404, 'KEGIATAN_TYPE_NOT_FOUND', 'Jenis kegiatan tidak ditemukan.');
        }

        $jenis = self::clean($data['jenis_kegiatan'] ?? null);
        if ($jenis !== null) {
            $row = Database::fetchOne(
                'SELECT * FROM kegiatans WHERE jenis = :jenis AND deleted_at IS NULL ORDER BY urutan LIMIT 1',
                [':jenis' => $jenis]
            );
            if ($row !== null) {
                return $row;
            }
        }

        throw new HttpException(422, 'VALIDATION_ERROR', 'Jenis kegiatan tidak dikenal.', [
            'kegiatan_id' => ['Jenis kegiatan tidak dikenal.'],
        ]);
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function petugasFor(int $instansiId, mixed $petugasId, ?int $actorId): ?array
    {
        if ($petugasId !== null && $petugasId !== '') {
            $id = (int) $petugasId;
            $row = Database::fetchOne(
                'SELECT u.*, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id
                 WHERE u.id = :id AND u.instansi_id = :iid AND u.status = \'aktif\' LIMIT 1',
                [':id' => $id, ':iid' => $instansiId]
            );
            if ($row === null) {
                throw new HttpException(404, 'PETUGAS_NOT_FOUND', 'Petugas tidak ditemukan.');
            }
            if (!in_array((string) ($row['role_name'] ?? ''), ['petugas', 'staff'], true)) {
                throw new HttpException(403, 'FORBIDDEN', 'Petugas yang dipilih bukan petugas lapangan.');
            }
            return $row;
        }

        if ($actorId !== null) {
            $row = Database::fetchOne(
                'SELECT u.*, r.name AS role_name FROM users u LEFT JOIN roles r ON r.id = u.role_id
                 WHERE u.id = :id AND u.status = \'aktif\' LIMIT 1',
                [':id' => $actorId]
            );
            if ($row !== null
                && in_array((string) ($row['role_name'] ?? ''), ['petugas', 'staff'], true)
                && (int) ($row['instansi_id'] ?? 0) === $instansiId
            ) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string,UploadedFile> $uploaded
     * @return array<string,StoredFile>
     */
    private static function storePhotos(array $uploaded, ?int $entityId, UploadService $uploads): array
    {
        $stored = [];
        foreach (self::PHOTO_FIELDS as $field) {
            $file = $uploaded[$field] ?? null;
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue;
            }
            $stored[$field] = $uploads->store($file, 'kegiatan', $entityId, 'kegiatan');
        }
        return $stored;
    }

    public static function attachPhoto(string $field, StoredFile $file, int $entityId, int $actorId): void
    {
        Database::execute(
            'INSERT INTO file_attachments (entity_type, entity_id, field_name, original_name, stored_path, mime_type, size_bytes, checksum_sha256, uploaded_by)
             VALUES (:type, :entity, :field, :original, :path, :mime, :size, :checksum, :uploaded_by)',
            [
                ':type' => 'kegiatan',
                ':entity' => $entityId,
                ':field' => $field,
                ':original' => $file->originalName,
                ':path' => $file->storedPath,
                ':mime' => $file->mimeType,
                ':size' => $file->sizeBytes,
                ':checksum' => $file->checksum,
                ':uploaded_by' => $actorId,
            ]
        );
    }

    /**
     * @param array<string,StoredFile> $stored
     */
    public static function attachPhotos(array $stored, int $entityId, int $actorId): void
    {
        foreach ($stored as $field => $file) {
            Database::execute(
                'INSERT INTO file_attachments (entity_type, entity_id, field_name, original_name, stored_path, mime_type, size_bytes, checksum_sha256, uploaded_by)
                 VALUES (:type, :entity, :field, :original, :path, :mime, :size, :checksum, :uploaded_by)',
                [
                    ':type' => 'kegiatan',
                    ':entity' => $entityId,
                    ':field' => $field,
                    ':original' => $file->originalName,
                    ':path' => $file->storedPath,
                    ':mime' => $file->mimeType,
                    ':size' => $file->sizeBytes,
                    ':checksum' => $file->checksum,
                    ':uploaded_by' => $actorId,
                ]
            );
        }
    }

    /**
     * @param array<string,StoredFile|string> $files
     */
    private static function removeStored(array $files, UploadService $uploads): void
    {
        foreach ($files as $file) {
            try {
                $uploads->delete($file);
            } catch (Throwable) {
                // Pembersihan best-effort; kegagalan tidak boleh menggangu
                // respons utama.
            }
        }
    }

    private static function clean(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private static function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @param array<string,mixed> $values
     * @return array<string,mixed>
     */
    private static function params(array $values): array
    {
        $params = [];
        foreach ($values as $key => $value) {
            $params[':' . $key] = $value;
        }
        return $params;
    }

    private static function insertSql(): string
    {
        return 'INSERT INTO data_kegiatans (instansi_id, subsistem_id, petugas_id, user_id, pelanggan_id, id_pelanggan,
                no_ba, kegiatan_id, jenis_kegiatan, tanggal_kegiatan, data_sesudah, koordinat,
                kondisi_box, kondisi_meter, shuntrip, pembatas, merek_pembatas, arus_pembatas,
                ratio_ct, cosphi, arus_r, arus_s, arus_t, tegangan_r, tegangan_s, tegangan_t,
                wbp, lwbp1, lwbp2, total, kvarh, error_kwh, error_ct_r, error_ct_s, error_ct_t,
                pintu_luar_atas, pintu_luar_bawah, terminal_kwh, modem, peruntukan, kesimpulan,
                data_box, foto_kwh, foto_mcb, foto_box_app, foto_modem, foto_ba, foto_bangunan,
                foto_1, foto_2, foto_3, foto_4, nomor_modem_baru, merk_modem_baru, type_modem_baru,
                gsm_baru, provider_baru, telepon_pelanggan, nama, alamat, nomor_meter, merk_meter,
                type_meter, gsm, provider, nomor_modem, merk_modem, type_modem, tarif_daya, daya,
                petugas, pergantian_modem, created_at, updated_at)
                VALUES (:instansi_id, :subsistem_id, :petugas_id, :user_id, :pelanggan_id, :id_pelanggan,
                :no_ba, :kegiatan_id, :jenis_kegiatan, :tanggal_kegiatan, :data_sesudah, :koordinat,
                :kondisi_box, :kondisi_meter, :shuntrip, :pembatas, :merek_pembatas, :arus_pembatas,
                :ratio_ct, :cosphi, :arus_r, :arus_s, :arus_t, :tegangan_r, :tegangan_s, :tegangan_t,
                :wbp, :lwbp1, :lwbp2, :total, :kvarh, :error_kwh, :error_ct_r, :error_ct_s, :error_ct_t,
                :pintu_luar_atas, :pintu_luar_bawah, :terminal_kwh, :modem, :peruntukan, :kesimpulan,
                :data_box, :foto_kwh, :foto_mcb, :foto_box_app, :foto_modem, :foto_ba, :foto_bangunan,
                :foto_1, :foto_2, :foto_3, :foto_4, :nomor_modem_baru, :merk_modem_baru, :type_modem_baru,
                :gsm_baru, :provider_baru, :telepon_pelanggan, :nama, :alamat, :nomor_meter, :merk_meter,
                :type_meter, :gsm, :provider, :nomor_modem, :merk_modem, :type_modem, :tarif_daya, :daya,
                :petugas, :pergantian_modem, :created_at, :updated_at)';
    }
}
