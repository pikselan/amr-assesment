# Arsitektur Sistem

Dokumen ini menjelaskan modul, tanggung jawab, alur request, dan hubungan antar-modul. Untuk detail tabel/kolom, lihat [`database.md`](database.md); untuk kontrak endpoint, lihat [`api.md`](api.md).

## 1. Gambaran lapisan

```
[Browser] ─┐
           ├─ HTTPS ─▶ public/index.php ─▶ Router ─▶ Controller ─▶ Database (MySQL/MariaDB)
[Android] ─┘                                      │
                                                  ├─ Service/Lib (validasi, upload, CSV, export)
                                                  └─ View (HTML) / JSON
```

- **Entry point tunggal:** `public/index.php`. Semua route non-static diarahkan ke sini lewat `.htaccess`; file statis tetap disajikan langsung.
- **Router:** memetakan metode + path ke controller. Parameter path dibaca dari `Request`.
- **Controller:** orkestrasi use case, memanggil service/helper, mengembalikan `Response`.
- **Database:** akses via `App\Database\Database`; semua query prepared statement. Tidak ada ORM.
- **View:** template HTML pure; tidak ada query SQL di dalam template.
- **Service/helper:** validasi, CSRF, upload, CSV, pagination, hash token, dll.

## 2. Modul

| Modul | Path/class | Tanggung jawab | Status |
|---|---|---|---|
| Bootstrap | `src/bootstrap.php` | Konstanta, `.env`, timezone, autoload, session, error handler | Selesai |
| Konfigurasi | `src/config/app.php`, `Env`, `Config` | Konfigurasi environment | Selesai |
| Router/HTTP | `src/http/*` | Routing, request, response, status code | Selesai |
| Validasi | `src/lib/Validator.php` | Aturan input web/API | Selesai |
| CSRF | `src/lib/Csrf.php` | Token dan verifikasi form | Selesai |
| Session/Auth | `src/lib/Auth.php`, `src/exceptions/LoginRequiredException.php` | Login, logout, role, permission, scope instansi | Selesai (batch 2) |
| Master instansi/subsistem | `InstansiController`, `SubsistemController` | CRUD master, nonaktifkan (soft) | Selesai (batch 3) |
| Pengguna | `UserController` | CRUD user, pembatasan role/instansi, nonaktifkan | Selesai (batch 3) |
| Pelanggan | `PelangganController`, `PelangganImport` | CRUD, import/export CSV, detail, soft delete | Selesai (batch 3) |
| Kegiatan | `KegiatanController`, `KegiatanService` | Form multi-bagian, upload foto, GPS, CRUD, export rentang | Selesai (batch 4) |
| Laporan | `HomeController::dashboard` | KPI dan rincian per jenis/petugas; laporan dedikat belum | Dashboard ada; laporan mendalam belum |
| API v1 | `ApiAuthController`, `ApiCustomerController`, `ApiActivityController`, `ApiAuth` | Login/refresh token, pelanggan, kegiatan, foto, export | Inti selesai (batch 5); sync belum |
| Audit | `audit_logs` + `Audit::log()` | Jejak login/logout, master, pelanggan, user, kegiatan, API | Login/logout + batch 3–5 |
| File upload | `src/lib/UploadService.php` | Validasi, penyimpanan, relokasi, hapus | Fondasi + integrasi form kegiatan/API |
| CSV | `CsvReader`, `ExportService`, `PelangganImport` | Impor/ekspor pelanggan; export kegiatan | Pelanggan dan kegiatan selesai (batch 3–5) |
| Database | `src/database/Database.php` | PDO singleton, prepared statement, transaksi | Selesai |

## 3. Alur request

1. Request masuk ke `public/index.php`.
2. `bootstrap.php` memuat konfigurasi, session (web), autoloader, dan error handler.
3. `Router::match()` mencari route berdasarkan method dan path.
4. Controller dijalankan; controller dapat memanggil `Database`, helper, dan service.
5. Controller mengembalikan `Response`:
   - `Response::view()` untuk HTML (render `templates/*` + layout).
   - `Response::json()` untuk API.
   - `Response::redirect()` untuk redirect.
   - `Response::file()` untuk file/statik kontroled.
6. `Response::send()` menetapkan status/header, mengeksekusi output, dan menutup request.
7. `HttpException` yang thrown ditangkap di front controller dan diubah menjadi halaman error 403/404/500 atau respons JSON.

## 4. Alur login (batch 2)

1. Pengguna membuka `/login`; halaman memuat token CSRF dari sesi.
2. `POST /login` memeriksa CSRF (`Csrf::verify`), lalu memvalidasi email/kata sandi (`Validator`).
3. `Auth::attempt()`:
   - menormalkan email (lowercase) dan memeriksa pembatasan (`login_attempts`, 5 kegagalan/15 menit);
   - memuat user lalu `password_verify()`; jika user tidak ditemukan, hash dummy dipakai agar waktu respons seragam;
   - pada sukses: update `last_login_at`/`last_login_ip`, catat `login_attempts` sukses, tulis audit `login`.
4. `Auth::login()` memanggil `session_regenerate_id(true)`, menyimpan `user_id`/`login_at`, mengosongkan cache permission, dan langsung merotasi token CSRF.
5. Pilihan instansi:
   - superadmin dengan 1 pilihan otomatis dipilih;
   - superadmin dengan >1 pilihan redirect `/instansi`;
   - role instansi (admin/staff/petugas) selalu punya 1 pilihan dan otomatis dipilih.
6. `Auth::requireLogin()` memuat user tiap request; jika sesi absen, melempar `LoginRequiredException` yang ditangkap front controller (redirect HTML / 401 JSON).
7. `Auth::requirePermission($key)` memeriksa `permission_role` + `user_roles`; `Auth::requireRole($roles)` memeriksa role utama/tambahan. Superadmin melewati pemeriksaan permission karena punya semua key.
8. `Auth::setInstansi()` memvalidasi bahwa instansi aktif dan, untuk role non-superadmin, bahwa pilihan sama dengan `users.instansi_id`; subsistem harus milik instansi yang sama.

## 5. Alur catat kegiatan (rencana batch 5)

1. Petugas/staff membuka `/kegiatan/buat`.
2. Memilih pelanggan (search) atau klik “pelanggan baru” untuk mengisi inline.
3. Form multi-bagian: data pelanggan, box, kegiatan, kondisi, pengukuran, catatan, foto.
4. Upload foto diantara input; file disimpan sementara; setelah simpan, dipindahkan ke path final dan path ditulis ke kolom `foto_*`.
5. Validasi field; CSRF; izin; jika pelanggan baru, simpan terlebih dahulu untuk mendapatkan ID.
6. `INSERT` ke `data_kegiatans` dalam transaksi; `audit_logs` dicatat; redirect ke detail/halaman list.
7. Jika upload gagal setelah simpan, tampilkan error dan biarkan file sementara untuk dibersihkan.

## 6. Alur import pelanggan (batch 3)

1. Pengguna memilih file CSV (maksimal 20 MB; `.csv`/`.txt`) pada `/pelanggan/import`.
2. `CsvReader` membaca header, strip BOM, dan mendeteksi delimiter (`;`, `,`, tab, `|`).
3. `PelangganImport` memetakan header ke kolom pelanggan; nilai literal `null` dan sel kosong diubah menjadi NULL.
4. Setiap baris di-match per instansi berdasarkan `id_pelanggan`, atau `nomor_meter` bila ID tidak tersedia.
5. Mode `upsert` memperbarui baris yang ditemukan; mode `insert` melewati baris duplikat.
6. Impor dijalankan dalam satu transaksi; kolom kosong tidak menghapus nilai lama (COALESCE). Baris bermasalah dicatat ke log dan dijelaskan lewat flash.
7. Rincian: `total`, `inserted`, `updated`, `skipped`, dan baris bermasalah.

## 7. Alur export kegiatan (batch 4)

1. Pengguna memilih rentang tanggal, instansi, opsional jenis/petugas/pelanggan.
2. Query membatasi `tanggal_kegiatan` antara `:dari` dan `:sampai`, serta `deleted_at IS NULL`.
3. `ExportService::activityRow()` memetakan baris ke 64 kolom sesuai format referensi.
4. File CSV BOM UTF-8 ditulis ke `storage/exports/` dengan nama `kegiatan_{instansi}_{dari}_{sampai}_{timestamp}.csv`, lalu dikirim sebagai attachment dan dihapus setelah download.
5. Tidak menyimpan file permanen; rincian baris tidak dicampur ke CSV.

## 8. ERD ringkas

```mermaid
erDiagram
  INSTANSI ||--|o{ SUBSISTEM : memiliki
  INSTANSI ||--|o{ PELANGGAN : memiliki
  INSTANSI ||--|o{ DATA_KEGIATAN : mencatat
  PELANGGAN ||--|o{ DATA_KEGIATAN : dilaporkan
  KEGIATAN ||--|o{ DATA_KEGIATAN : jenisnya
  KEGIATAN ||--|o{ KEGIATAN_INSTANSI : tersedia
  INSTANSI ||--|o{ KEGIATAN_INSTANSI : cakupan
  USERS ||--|o{ DATA_KEGIATAN : petugas
  USERS ||--|o{ DATA_KEGIATAN : user aksi
  USERS ||--|o{ API_TOKENS : memiliki
  USERS ||--|o{ AUDIT_LOGS : memicu
  USERS }o--|| ROLES : role utama
  USERS ||--|o{ USER_ROLES : peran tambahan
  ROLES ||--|o{ USER_ROLES : peran tambahan
  ROLES ||--|o{ PERMISSION_ROLE : grant
  PERMISSIONS ||--|o{ PERMISSION_ROLE : kunci
  DATA_TYPES ||--|o{ DATA_ROWS : field
  INSTANSI ||--|o{ FILE_ATTACHMENTS : lewat entity
  PELANGGAN ||--|o{ FILE_ATTACHMENTS : berkas
  DATA_KEGIATAN ||--|o{ FILE_ATTACHMENTS : foto
  SETTINGS }o--|| INSTANSI : konfigurasi
```

Catatan ERD: `data_kegiatans.subsistem_id` bersifat nullable (nullable); `data_kegiatans.petugas_id` dan `user_id` dapat berbeda; `file_attachments` menggunakan polimorfik `entity_type` + `entity_id` karena satu tabel melayani beberapa tipe entitas.

## 9. Relasi dan integritas

- `pelanggans.instansi_id` wajib; setiap pelanggan hanya milik satu instansi.
- `data_kegiatans.instansi_id` wajib; `pelanggan_id` harus milik instansi yang sama (dicek di aplikasi; DB tidak bisa menegakkan cross-table dengan FK sederhana).
- `data_kegiatans.kegiatan_id` harus mengarah ke `kegiatans` yang aktif (pilihan di aplikasi; DB hanya FK).
- `data_kegiatans.petugas_id` dan `user_id` nullable agar data historis tidak hilang saat user dihapus.
- `data_kegiatans.subsistem_id` nullable untuk kompatibilitas; aplikasi menyimpulkannya dari instansi.
- `pelanggans.id_pelanggan` unik per instansi; `nomor_meter` tidak unik karena mungkin ada duplikat/typo.
- `data_kegiatans` tidak memiliki unique constraint pada `no_ba` karena satu BA dapat punya beberapa catatan.

## 10. Logging & audit

- `Logger` menulis log aplikasi ke `storage/logs/app.log` (JSON line) untuk error/debug.
- `audit_logs` direncankan untuk operasi penting: login gagal/sukses, ubah master, impor/ekspor, CRUD pelanggan/kegiatan, pembuatan token.
- Log tidak boleh memuat password, token plaintext, atau data sensitif yang tidak perlu.

## 11. Deployment

- Dokumentasi root direkomendasikan: `public/` sebagai document root.
- `.env` tidak boleh web-accessible; `.gitignore` mengecualikannya.
- Direktori upload harus writable oleh user web server tetapi tidak executable.
- Backup: `mysqldump --single-transaction` untuk database; salin direktori upload terpisah.
- Skema versi tercatat di `schema_version`; perubahan schema future membutuhkan migrasi berversi.

## 12. Status implementasi

Yang sudah ada: bootstrap, router, request/response, validasi, CSRF, pagination, database access, upload foundation, CSV foundation, installer, health check, landing page, skema/seed, autentikasi sesi, RBAC, pemilihan instansi/subsistem, dashboard, CRUD pelanggan + import/export, CRUD user, master instansi/subsistem, form kegiatan multi-bagian dengan upload/GPS, dan API v1 inti (login token, pelanggan, kegiatan, foto, export).

Yang belum: laporan dedikat, sinkronisasi batch `/sync/*`, dan tool konsolidasi legacy. Lihat `progress.md` untuk rincian.
