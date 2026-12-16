<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database\Database;
use App\Http\Request;
use App\Http\Response;
use App\Lib\Auth;
use App\Lib\Config;

final class HomeController
{
    public function index(Request $request, array $params = []): Response
    {
        return Response::view('landing', [
            'title' => Config::get('app.name', 'AMR Lisna') . ' — Portal Lapangan',
            'appName' => Config::get('app.name', 'AMR Lisna'),
            'appShortName' => Config::get('app.short_name', 'AMR Lisna'),
            'appLogo' => Config::get('app.logo', 'assets/img/logo.png'),
        ]);
    }

    /**
     * Dashboard ter-scope instansi yang dipilih pengguna.
     * Diperlukan dashboard.view; superadmin tanpa pilihan instansi akan diarahkan ke /instansi.
     */
    public function dashboard(Request $request, array $params = []): Response
    {
        $user = Auth::requireLogin();
        Auth::requirePermission('dashboard.view');
        $instansiId = Auth::instansiId();

        if ($instansiId === null) {
            if (Auth::isSuperadmin()) {
                flash('info', 'Pilih instansi/subsistem untuk melihat dashboard.');
                return Response::redirect('/instansi');
            }
            $instansiId = (int) ($user['instansi_id'] ?? 0);
        }
        if ($instansiId === 0) {
            Auth::logout();
            return Response::redirect('/login');
        }

        $instansi = Auth::instansi();
        $subsistem = Auth::subsistem();

        $totalPelanggan = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM pelanggans WHERE instansi_id = :iid AND deleted_at IS NULL',
            [':iid' => $instansiId]
        );
        $totalKegiatan = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM data_kegiatans WHERE instansi_id = :iid AND deleted_at IS NULL',
            [':iid' => $instansiId]
        );
        $bulanIni = (new \DateTimeImmutable('first day of this month'))->format('Y-m-01 00:00:00');
        $bulanIniKegiatan = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM data_kegiatans WHERE instansi_id = :iid AND deleted_at IS NULL AND tanggal_kegiatan >= :dari',
            [':iid' => $instansiId, ':dari' => $bulanIni]
        );

        $perJenis = Database::fetchAll(
            'SELECT k.jenis AS label, COUNT(*) AS jumlah
             FROM data_kegiatans d JOIN kegiatans k ON k.id = d.kegiatan_id
             WHERE d.instansi_id = :iid AND d.deleted_at IS NULL
             GROUP BY k.jenis ORDER BY jumlah DESC, k.jenis',
            [':iid' => $instansiId]
        );
        foreach ($perJenis as &$row) {
            $row['jumlah'] = (int) $row['jumlah'];
        }
        unset($row);

        $perPetugas = Database::fetchAll(
            'SELECT u.name AS label, COUNT(*) AS jumlah
             FROM data_kegiatans d JOIN users u ON u.id = d.petugas_id
             WHERE d.instansi_id = :iid AND d.deleted_at IS NULL
             GROUP BY u.name ORDER BY jumlah DESC, u.name',
            [':iid' => $instansiId]
        );
        foreach ($perPetugas as &$row) {
            $row['jumlah'] = (int) $row['jumlah'];
        }
        unset($row);

        $akses = $this->groupPermissions(Auth::permissions());

        $safeUser = [
            'id' => (int) $user['id'],
            'name' => (string) ($user['name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'role_name' => (string) ($user['role_name'] ?? ''),
        ];

        return Response::view('dashboard', [
            'title' => 'Dashboard — ' . Config::get('app.name', 'AMR Lisna'),
            'currentPage' => 'home',
            'instansi' => $instansi,
            'subsistem' => $subsistem,
            'kpi' => [
                'pelanggan' => $totalPelanggan,
                'kegiatan' => $totalKegiatan,
                'bulan_ini' => $bulanIniKegiatan,
            ],
            'perJenis' => $perJenis,
            'perPetugas' => $perPetugas,
            'akses' => $akses,
            'user' => $safeUser,
        ]);
    }

    /**
     * @param array<int,string> $keys
     * @return array<string,array<int,string>>
     */
    private function groupPermissions(array $keys): array
    {
        $groups = [];
        foreach ($keys as $key) {
            if ($key === '') {
                continue;
            }
            if (str_contains($key, '.')) {
                [$prefix, $action] = explode('.', $key, 2);
            } else {
                $prefix = 'system';
                $action = $key;
            }
            $groups[$prefix] ??= [];
            $groups[$prefix][] = $action;
        }
        ksort($groups);
        return $groups;
    }
}
