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

| Modul | Path/class | Tanggung jawab | Status batch 1 |
|---|---|---|---|
| Bootstrap | `src/bootstrap.php` | Konstanta, `.env`, timezone, autoload, session, error handler | Selesai |
| Konfigurasi | `src/config/app.php`, `Env`, `Config` | Konfigurasi environment | Selesai |
| Router/HTTP | `src/http/*` | Routing, request, response, status code | Selesai |
| Validasi | `src/lib/Validator.php` | Aturan input web/API | Selesai |
| CSRF | `src/lib/Csrf.php` | Token dan verifikasi form | Selesai |
| Session/Auth | `src/lib/Auth.php`, `src/exceptions/LoginRequiredException.php` | Login, logout, role, permission, scope instansi | Selesai (batch 2) |
| Master instansi/subsistem | controller/service (plan) | CRUD master | Belum (batch 3) |
| Pengguna | controller/service (plan) | CRUD user, pembatasan role | Belum (batch 3) |
| Pelanggan | controller/service (plan) | CRUD, import/export, detail | Belum (batch 4) |
| Kegiatan | controller/service (plan) | Form multi-bagian, upload, CRUD, export | Belum (batch 5) |
| Laporan | controller/service (plan) | Ringkasan per tanggal/jenis/petugas | Belum (batch 5) |
| API v1 | `public/api/*` atau route `/api/v1/*` (plan) | Kontrak JSON + token | Kecuali health |
| Audit | `audit_logs` + `Audit::log()` | Jejak login/logout/pemilihan instansi | Login/logout selesai; CRUD batch 3+ |
| File upload | `src/lib/UploadService.php` | Validasi, penyimpanan, relokasi, hapus | Fondasi selesai; integrasi form batch 5 |
| CSV | `CsvReader`, `ExportService` | Baca/ubah/ekspor | Fondasi selesai; controller batch 4–5 |
| Database | `src/db/Database.php` | PDO singleton, prepared statement, transaksi | Selesai |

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

## 6. Alur import pelanggan (rencana batch 4)

1. Pengguna memilih file CSV; aplikasi membaca header, mendeteksi delimiter.
2. Mode pratinjau menunjukkan baris pertama, jumlah baris, dan kolom yang dipetakan.
3. Impor dalam transaksi: upsert per `id_pelanggan` atau `nomor_meter`; validasi per baris.
4. Baris gagal dicatat ke log/response; baris sukses tetap commit (atau rollback sesuai opsi).
5. Laporan jumlah inserted/updated/skipped/error.

## 7. Alur export kegiatan (rencana batch 5)

1. Pengguna memilih rentang tanggal, instansi, opsional jenis/petugas/pelanggan.
2. Query membatasi `tanggal_kegiatan BETWEEN :dari AND :sampai` dan `deleted_at IS NULL`.
3. `ExportService::activityRow()` memetakan baris ke 64 kolom sesuai format referensi.
4. File CSV BOM UTF-8 ditulis ke direktori temporer/download; nama file `laporan_kegiatan_{instansi}_{dari}_{sampai}.csv`.
5. Tidak menyimpan file permanen kecuali opsi arsip.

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

Yang sudah ada: bootstrap, router, request/response, validasi, CSRF, pagination, database access, upload foundation, CSV foundation, installer, health check, landing page, skema/seed, autentikasi sesi, RBAC, pemilihan instansi/subsistem, dan dashboard ter-scope.

Yang belum: controller/modul bisnis (pelanggan, kegiatan, laporan), endpoint API selain health, dan tool konsolidasi legacy. Lihat `progress.md` untuk rincian.
