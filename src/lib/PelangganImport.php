<?php
declare(strict_types=1);

namespace App\Lib;

use App\Database\Database;
use RuntimeException;

/**
 * Impor/update pelanggan dari CSV.
 *
 * Prinsip: baris dipetakan ke kolom pelanggan, lalu di-match ke pelanggan
 * yang ada per instansi berdasarkan `id_pelanggan`, atau `nomor_meter`
 * bila ID tidak tersedia. Kolom kosong pada baris impor tidak menghapus
 * nilai yang sudah ada (COALESCE) agar impor parsial tidak kehilangan data.
 */
final class PelangganImport
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    /** @var array<int,string> */
    private const FIELDS = [
        'id_pelanggan', 'nama', 'alamat', 'telepon', 'tarif_daya', 'daya',
        'nomor_meter', 'merk_meter', 'type_meter', 'nomor_modem', 'merk_modem',
        'type_modem', 'gsm', 'provider', 'berkas', 'nomor_box', 'nomor_urut',
        'kode_box', 'nomor_map',
    ];

    /** @var array<string,string> */
    private const ALIASES = [
        'idpel' => 'id_pelanggan',
        'idpelanggan' => 'id_pelanggan',
        'nama' => 'nama',
        'napelanggan' => 'nama',
        'namapelanggan' => 'nama',
        'alamat' => 'alamat',
        'telepon' => 'telepon',
        'tarif' => 'tarif_daya',
        'tarifdaya' => 'tarif_daya',
        'daya' => 'daya',
        'nomormeter' => 'nomor_meter',
        'merkmeter' => 'merk_meter',
        'typemeter' => 'type_meter',
        'nomormodem' => 'nomor_modem',
        'merkmodem' => 'merk_modem',
        'typemodem' => 'type_modem',
        'provider' => 'provider',
        'providergsm' => 'provider',
        'providersms' => 'provider',
        'nomorgsm' => 'gsm',
        'gsm' => 'gsm',
        'berkas' => 'berkas',
        'nomorbox' => 'nomor_box',
        'nomorurut' => 'nomor_urut',
        'kodebox' => 'kode_box',
        'nomormap' => 'nomor_map',
        'status' => 'status',
    ];

    private function __construct()
    {
    }

    /**
     * @return array{total:int,inserted:int,updated:int,skipped:int,errors:array<int,string>}
     */
    public static function import(string $path, int $instansiId, int $actorId, string $mode = 'upsert'): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('File CSV tidak ditemukan atau tidak dapat dibaca.');
        }
        $size = filesize($path);
        if ($size === false || $size <= 0) {
            throw new RuntimeException('File CSV kosong.');
        }
        if ($size > self::MAX_BYTES) {
            throw new RuntimeException('File CSV terlalu besar (maksimal ' . self::formatBytes(self::MAX_BYTES) . ').');
        }

        $csv = CsvReader::read($path);
        $mapping = [];
        foreach ($csv['headers'] as $index => $header) {
            $key = self::normalizeKey($header);
            if (isset(self::ALIASES[$key])) {
                $mapping[self::ALIASES[$key]] = $index;
            }
        }
        if (!isset($mapping['nama']) && !isset($mapping['id_pelanggan']) && !isset($mapping['nomor_meter'])) {
            throw new RuntimeException('Header CSV tidak dikenali. Butuh minimal kolom "Nama Pelanggan", "ID Pel", atau "Nomor Meter".');
        }

        $result = ['total' => count($csv['rows']), 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];

        Database::transaction(function () use ($csv, $mapping, $instansiId, $actorId, $mode, &$result): void {
            $pdo = Database::pdo();
            $selectById = $pdo->prepare(
                'SELECT * FROM pelanggans WHERE instansi_id = ? AND id_pelanggan = ? AND deleted_at IS NULL LIMIT 1'
            );
            $selectByMeter = $pdo->prepare(
                'SELECT * FROM pelanggans WHERE instansi_id = ? AND nomor_meter = ? AND deleted_at IS NULL LIMIT 1'
            );
            $insert = $pdo->prepare(
                'INSERT INTO pelanggans (instansi_id, id_pelanggan, nama, alamat, telepon, tarif_daya, daya,
                 nomor_meter, merk_meter, type_meter, nomor_modem, merk_modem, type_modem, gsm, provider,
                 berkas, nomor_box, nomor_urut, kode_box, nomor_map, status, created_by, updated_by,
                 created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');
            $generated = 0;

            foreach ($csv['rows'] as $rowIndex => $row) {
                $line = $rowIndex + 2;
                $data = [];
                foreach ($mapping as $field => $column) {
                    $value = isset($row[$column]) ? (string) $row[$column] : '';
                    $data[$field] = self::clean($value);
                }

                if (self::isBlankRow($data)) {
                    $result['skipped']++;
                    continue;
                }

                $id = $data['id_pelanggan'] ?? '';
                $meter = $data['nomor_meter'] ?? null;
                if ($id === '' && ($meter === null || $meter === '')) {
                    $result['skipped']++;
                    $result['errors'][] = 'Baris ' . $line . ': ID Pel dan Nomor Meter keduanya kosong.';
                    continue;
                }

                $existing = null;
                if ($id !== '') {
                    $selectById->execute([$instansiId, $id]);
                    $existing = $selectById->fetch() ?: null;
                }
                if ($existing === null && $meter !== null && $meter !== '') {
                    $selectByMeter->execute([$instansiId, $meter]);
                    $existing = $selectByMeter->fetch() ?: null;
                }

                if ($mode === 'insert' && $existing !== null) {
                    $result['skipped']++;
                    $result['errors'][] = 'Baris ' . $line . ': ID pelanggan sudah ada (mode insert).';
                    continue;
                }

                try {
                    if ($existing !== null) {
                        $fields = [];
                        $params = [];
                        foreach (self::FIELDS as $field) {
                            if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                                continue;
                            }
                            if ($field === 'id_pelanggan') {
                                continue;
                            }
                            $fields[] = $field . ' = ?';
                            $params[] = $data[$field];
                        }
                        if ($fields !== []) {
                            $fields[] = 'updated_by = ?';
                            $params[] = $actorId;
                            $fields[] = 'updated_at = ?';
                            $params[] = $now;
                            $params[] = (int) $existing['id'];
                            $pdo->prepare('UPDATE pelanggans SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
                        }
                        $result['updated']++;
                        continue;
                    }

                    if ($id === '') {
                        $generated++;
                        $id = 'P-' . $instansiId . '-' . $generated;
                        $selectById->execute([$instansiId, $id]);
                        if ($selectById->fetch()) {
                            $result['skipped']++;
                            $result['errors'][] = 'Baris ' . $line . ': ID pelanggan yang digenerasikan sudah ada.';
                            continue;
                        }
                    }

                    $status = $data['status'] ?? 'aktif';
                    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                        $status = 'aktif';
                    }

                    $insert->execute([
                        $instansiId,
                        $id,
                        $data['nama'] ?? null,
                        $data['alamat'] ?? null,
                        $data['telepon'] ?? null,
                        $data['tarif_daya'] ?? null,
                        $data['daya'] ?? null,
                        $data['nomor_meter'] ?? null,
                        $data['merk_meter'] ?? null,
                        $data['type_meter'] ?? null,
                        $data['nomor_modem'] ?? null,
                        $data['merk_modem'] ?? null,
                        $data['type_modem'] ?? null,
                        $data['gsm'] ?? null,
                        $data['provider'] ?? null,
                        $data['berkas'] ?? null,
                        $data['nomor_box'] ?? null,
                        $data['nomor_urut'] ?? null,
                        $data['kode_box'] ?? null,
                        $data['nomor_map'] ?? null,
                        $status,
                        $actorId,
                        $actorId,
                        $now,
                        $now,
                    ]);
                    $result['inserted']++;
                } catch (\PDOException $exception) {
                    $result['skipped']++;
                    // Pesan PDO dapat menyertakan nama tabel/kolom; jangan
                    // membocorkan detail internal ke respons API atau flash.
                    $result['errors'][] = 'Baris ' . $line . ': data konflik atau tidak valid.';
                }
            }
        });

        return $result;
    }

    private static function isBlankRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }
        return true;
    }

    private static function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '' || strcasecmp($value, 'null') === 0) {
            return null;
        }
        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }

    private static function normalizeKey(string $header): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(trim($header))) ?? '';
    }

    private static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float) $bytes;
        $unit = 0;
        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }
        return round($value, 1) . ' ' . $units[$unit];
    }
}
