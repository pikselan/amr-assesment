<?php
declare(strict_types=1);

namespace App\Lib;

use RuntimeException;

final class ExportService
{
    private function __construct()
    {
    }

    public static function customerHeaders(bool $includeInstansi = false): array
    {
        $headers = ['No'];
        if ($includeInstansi) {
            $headers[] = 'Instansi';
        }
        return array_merge($headers, [
            'ID Pel', 'Nama Pelanggan', 'Alamat', 'Tarif', 'Daya',
            'Nomor Meter', 'Merk Meter', 'Tipe Meter',
            'Nomor Modem', 'Merk Modem', 'Tipe Modem', 'Provider GSM', 'Nomor GSM',
            'Berkas', 'Nomor Box', 'Nomor Urut', 'Kode Box', 'Nomor Map',
        ]);
    }

    /**
     * @param array<string,mixed> $pelanggan
     * @return array<int,mixed>
     */
    public static function customerRow(array $pelanggan, int $number, bool $includeInstansi = false): array
    {
        $row = [$number];
        if ($includeInstansi) {
            $row[] = self::pick($pelanggan, ['instansi_nama', 'instansi_kode']);
        }
        $row = array_merge($row, [
            self::pick($pelanggan, ['id_pelanggan']),
            self::pick($pelanggan, ['nama']),
            self::pick($pelanggan, ['alamat']),
            self::pick($pelanggan, ['tarif_daya']),
            self::pick($pelanggan, ['daya']),
            self::pick($pelanggan, ['nomor_meter']),
            self::pick($pelanggan, ['merk_meter']),
            self::pick($pelanggan, ['type_meter']),
            self::pick($pelanggan, ['nomor_modem']),
            self::pick($pelanggan, ['merk_modem']),
            self::pick($pelanggan, ['type_modem']),
            self::pick($pelanggan, ['provider']),
            self::pick($pelanggan, ['gsm']),
            self::pick($pelanggan, ['berkas']),
            self::pick($pelanggan, ['nomor_box']),
            self::pick($pelanggan, ['nomor_urut']),
            self::pick($pelanggan, ['kode_box']),
            self::pick($pelanggan, ['nomor_map']),
        ]);
        return $row;
    }

    public static function activityHeaders(): array
    {
        return [
            'No', 'No BA', 'Jenis Kegiatan', 'ID Pel', 'Tarif', 'Daya',
            'Nama Pelanggan', 'Alamat', 'Merk Meter', 'Tipe Meter', 'Nomor Meter',
            'Merk Modem', 'Tipe Modem', 'Nomor Modem', 'Provider GSM', 'Nomor GSM',
            'Lokasi', 'Telepon Pelanggan', 'Berkas', 'Nomor Box', 'Nomor Urut',
            'Segel Lama', 'Segel Baru', 'Nomor Modem Baru', 'Merk Modem Baru',
            'Tipe Modem Baru', 'Provider GSM Baru', 'Nomor GSM Baru',
            'Jenis Box', 'Kondisi Meter', 'Kondisi SR', 'Shuntrip', 'Pembatas',
            'Merek Pembatas', 'Arus Pembatas', 'Ratio CT', 'Cosphi', 'Pemakaian',
            'Kode Box', 'Nomor Map',
            'Arus R', 'Arus S', 'Arus T',
            'Tegangan R', 'Tegangan S', 'Tegangan T',
            'Error KWH', 'Error CT R', 'Error CT S', 'Error CT T', 'Input Tegangan',
            'WBP', 'LWBP1', 'LWBP2', 'Total', 'kVarh',
            'Pintu Luar Atas', 'Pintu Luar Bawah', 'Terminal kWh', 'Modem',
            'Peruntukan', 'Kesimpulan', 'Tanggal', 'Petugas',
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<int,mixed>
     */
    public static function activityRow(array $row, int $number): array
    {
        return [
            $number,
            self::pick($row, ['no_ba']),
            self::pick($row, ['jenis_kegiatan', 'jenis']),
            self::pick($row, ['id_pelanggan', 'p_id_pelanggan']),
            self::pick($row, ['tarif_daya', 'p_tarif_daya']),
            self::pick($row, ['daya', 'p_daya']),
            self::pick($row, ['nama', 'p_nama']),
            self::pick($row, ['alamat', 'p_alamat']),
            self::pick($row, ['merk_meter', 'p_merk_meter']),
            self::pick($row, ['type_meter', 'p_type_meter']),
            self::pick($row, ['nomor_meter', 'p_nomor_meter']),
            self::pick($row, ['merk_modem', 'p_merk_modem']),
            self::pick($row, ['type_modem', 'p_type_modem']),
            self::pick($row, ['nomor_modem', 'p_nomor_modem']),
            self::pick($row, ['provider', 'p_provider']),
            self::pick($row, ['gsm', 'p_gsm']),
            self::pick($row, ['koordinat']),
            self::pick($row, ['telepon_pelanggan', 'p_telepon']),
            self::pick($row, ['berkas', 'p_berkas']),
            self::pick($row, ['nomor_box', 'p_nomor_box']),
            self::pick($row, ['nomor_urut', 'p_nomor_urut']),
            self::pick($row, ['segel_lama']),
            self::pick($row, ['segel_baru']),
            self::pick($row, ['nomor_modem_baru']),
            self::pick($row, ['merk_modem_baru']),
            self::pick($row, ['type_modem_baru']),
            self::pick($row, ['provider_baru']),
            self::pick($row, ['gsm_baru']),
            self::pick($row, ['data_box', 'jenis_box']),
            self::pick($row, ['kondisi_meter']),
            self::pick($row, ['kondisi_sr']),
            self::pick($row, ['shuntrip']),
            self::pick($row, ['pembatas']),
            self::pick($row, ['merek_pembatas']),
            self::pick($row, ['arus_pembatas']),
            self::pick($row, ['ratio_ct']),
            self::pick($row, ['cosphi']),
            self::pick($row, ['pemakaian']),
            self::pick($row, ['kode_box', 'p_kode_box']),
            self::pick($row, ['nomor_map', 'p_nomor_map']),
            self::pick($row, ['arus_r']),
            self::pick($row, ['arus_s']),
            self::pick($row, ['arus_t']),
            self::pick($row, ['tegangan_r']),
            self::pick($row, ['tegangan_s']),
            self::pick($row, ['tegangan_t']),
            self::pick($row, ['error_kwh']),
            self::pick($row, ['error_ct_r']),
            self::pick($row, ['error_ct_s']),
            self::pick($row, ['error_ct_t']),
            self::pick($row, ['input_tegangan']),
            self::pick($row, ['wbp']),
            self::pick($row, ['lwbp1']),
            self::pick($row, ['lwbp2']),
            self::pick($row, ['total']),
            self::pick($row, ['kvarh']),
            self::pick($row, ['pintu_luar_atas']),
            self::pick($row, ['pintu_luar_bawah']),
            self::pick($row, ['terminal_kwh']),
            self::pick($row, ['modem']),
            self::pick($row, ['peruntukan']),
            self::pick($row, ['kesimpulan']),
            self::pick($row, ['tanggal_kegiatan', 'created_at']),
            self::pick($row, ['petugas', 'petugas_name']),
        ];
    }

    public static function csv(array $headers, array $rows, string $delimiter = ';'): string
    {
        $output = "\xEF\xBB\xBF";
        $output .= self::line($headers, $delimiter);
        foreach ($rows as $row) {
            $output .= self::line($row, $delimiter);
        }
        return $output;
    }

    public static function write(string $path, array $headers, array $rows, string $delimiter = ';'): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Tidak dapat membuat direktori ekspor.');
        }
        $result = file_put_contents($path, self::csv($headers, $rows, $delimiter));
        if ($result === false) {
            throw new RuntimeException('Tidak dapat menulis file ekspor.');
        }
    }

    /**
     * @param array<int,mixed> $values
     */
    private static function line(array $values, string $delimiter): string
    {
        $cells = [];
        foreach ($values as $value) {
            $cell = $value === null ? '' : (string) $value;
            $cell = str_replace(["\r", "\n"], ' ', $cell);
            // Cegah formula injection saat CSV dibuka di Excel/Sheets.
            // Tanda hubung awal aman dibiarkan agar nilai negatif tetap numerik.
            if ($cell !== '' && in_array($cell[0], ['=', '+', '@'], true)) {
                $cell = "'" . $cell;
            }
            if ($cell === '' || strpbrk($cell, $delimiter . '"') === false) {
                $cells[] = $cell;
                continue;
            }
            $cells[] = '"' . str_replace('"', '""', $cell) . '"';
        }
        return implode($delimiter, $cells) . "\r\n";
    }

    /**
     * @param array<string,mixed> $row
     * @param array<int,string> $keys
     */
    private static function pick(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null) {
                return $row[$key];
            }
        }
        return '';
    }
}
