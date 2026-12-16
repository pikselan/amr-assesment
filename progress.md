# Progress — AMR dan Assesment Lisna

> Cabang: `arena/29ec760a-amr-assesment` (base: `eaf7c18a7169e60cd55c79c5db9b1e83e6c428dd`)
> Update terakhir: batch 4–5 — form kegiatan multi-bagian + upload/GPS, serta API v1 inti (login token, pelanggan, kegiatan, foto, export).

## Status ringkas

| Item | Status |
|---|---|
| Struktur project PHP native | Selesai |
| Skema database tunggal (`db/schema.sql`) | Selesai — 21 tabel |
| Seed master + role/permission (`db/seed.sql`) | Selesai |
| Definisi field form (`db/seed_data.sql`) | Selesai — 105 field row |
| Installer CLI (`tools/install.php`) | Selesai — belum dieksekusi di runtime karena sandbox tidak menyediakan PHP/MySQL |
| Health check web/CLI | Selesai |
| Landing page publik | Selesai |
| Login / RBAC | Selesai — batch 2 |
| Modul pelanggan (CRUD + import/export) | Selesai — batch 3 |
| Modul kegiatan + upload | Selesai — batch 4 |
| API v1 (selain health) | Inti selesai — batch 5; sync belum |
| Konsolidasi database legacy | Belum — fase berikutnya (desain di `docs/legacy-consolidation.md`) |

## Yang dibangun pada batch 1

### Fondasi aplikasi

- `src/bootstrap.php` — konstanta, pemuatan `.env`, timezone, autoloader, session hardening, error handler.
- `src/config/app.php` + `src/lib/Env.php` + `src/lib/Config.php` — konfigurasi environment.
- `src/http/` — `Request`, `Response`, `Router`, `HttpException`.
- `src/lib/` — `Database`, `Validator`, `Csrf`, `Pagination`, `Logger`, `Helpers`, `UploadedFile`, `StoredFile`, `UploadService`, `CsvReader`, `ExportService`, `SqlFile`.
- `public/index.php` — front controller; route `/`, `/health`, `/health.json`, `/api/v1/health`.
- `public/assets/` — CSS, JS, logo (logo asli dari file `logo.png` yang dipublikasikan).

### Database

- `db/schema.sql` — 21 tabel:
  - master: `instansi`, `subsistem`, `roles`, `users`, `user_roles`, `permissions`, `permission_role`, `tarif`, `kegiatans`, `kegiatan_instansi`;
  - transaksi: `pelanggans`, `data_kegiatans`;
  - metadata: `data_types`, `data_rows`, `settings`, `schema_version`;
  - audit/API: `file_attachments`, `audit_logs`, `api_tokens`, `api_rate_limits`, `login_attempts`.
- `db/seed.sql` — 4 role, 34 permission, 3 instansi, 4 subsistem, 12 tarif, 11 jenis kegiatan, 29 setting.
- `db/seed_data.sql` — 7 data type, 105 data row (76 field kegiatan, 23 field pelanggan, 6 field jenis kegiatan).

### Tooling

- `tools/install.php` — CLI installer: create database, jalankan schema/seed, buat superadmin, tulis `.env`.
- `tools/health.php` — health check CLI.
- `tools/create_admin.php` — buat/perbarui akun superadmin.
- `tools/verify_install.php` — verifikasi tabel, kolom, dan jumlah seed.
- `src/lib/SqlFile.php` — pemisahan file SQL tanpa menjalankan MySQL CLI.

### Dokumentasi

- `design.md` — desain, prinsip, model data, konsolidasi, role, CSV, upload, API, plan batch.
- `docs/arsitektur.md` — modul, alur request, hubungan antar-modul, ERD.
- `docs/database.md` — dictionary tabel, kunci, seed, aturan kualitas data.
- `docs/api.md` — kontrak API v1 dan status code.
- `docs/form-field-mapping.md` — pemetaan field dari screenshot OCR.
- `docs/legacy-consolidation.md` — rencana/tool konsolidasi database legacy.

## Yang dibangun pada batch 2

### Autentikasi dan sesi

- `src/lib/Auth.php` — `Auth::user()`, `is_logged_in()`, `requireLogin()`, `requirePermission()`, `requireRole()`, `hasRole()`, `can()`, `instansiId()`, `setInstansi()`, `choices()`, `canAccessInstansi()`, `attempt()`, `login()`, `logout()`. Data user/role/permission dimuat ulang tiap request; session hanya menyimpan `user_id`, `instansi_id`, `subsistem_id`, `login_at`.
- `src/exceptions/LoginRequiredException.php` — dipisah dari `HttpException` agar front controller dapat memredirect request HTML ke `/login` dan mengembalikan 401 JSON untuk request API.
- `src/lib/Audit.php` — tulis `audit_logs` untuk login/logout/pemilihan instansi; kegagalan menulis audit tidak menghentikan operasi utama.
- `src/lib/Csrf.php` — `verify()` kini menerima mixed agar payload bukan string (misal array) langsung ditolak 403, bukan menimbulkan TypeError.

### Endpoint dan alur

- `GET /login` — halaman masuk (CSRF token, tombol kembali ke landing).
- `POST /login` — validasi email/kata sandi, `password_verify()`, pembatasan 5 percobaan salah per 15 menit (`login_attempts`), rotasi session ID, audit login.
- `POST /logout` — verifikasi CSRF, rotasi session ID, hapus `user_id`; pesan logout tetap tampil lewat flash.
- `GET /instansi` — daftar pilihan instansi/subsistem berdasarkan role dan `instansi_id`.
- `POST /instansi/select` — validasi pilihan; superadmin dapat memilih instansi mana pun, role lain hanya instansinya sendiri.
- `GET /home` — dashboard ter-scope instansi yang dipilih (kPI pelanggan/laporan, ringkasan per jenis kegiatan dan per petugas, daftar akses permission).

### Supervisi (RBAC)

- `Auth::permissions()` membaca `permission_role` untuk role utama + `user_roles`; `can('kegiatan.export')` diperiksa di controller, bukan hanya di UI.
- Superadmin diakui melalui role `superadmin` (`role_name` dari JOIN `roles`), bukan melalui ID keras.
- Akses instansi: superadmin `instansi_id = NULL` dapat mengakses semua instansi; admin/staff/petugas dibatasi ke `users.instansi_id`.
- Middleware fungsional: `Auth::requireLogin()` melempar `LoginRequiredException`; `Auth::requirePermission()`/`requireRole()` melempar `HttpException(403)`.

### Front controller dan template

- `public/index.php` — menangkap `LoginRequiredException` (redirect HTML / 401 JSON) dan `ValidationException` (422; detail ditampilkan karena bukan data sensitif).
- `src/http/Response.php` — detail validasi 422 selalu ditampilkan, bukan hanya saat debug.
- `templates/login.php`, `templates/select-instansi.php`, `templates/dashboard.php` — halaman masuk, pemilihan instansi, dashboard.
- `templates/layout.php` — navigasi kondisional (Masuk vs Dashboard/Instansi), chip nama user, tombol logout berupa form POST + CSRF.
- `public/assets/css/app.css` — kelas `.auth-wrap`, `.instansi-grid`, `.instansi-card`, `.topbar-user`, `.inline-form`, `.kpi .kpi-text`.
- `src/lib/global.php` — helper `is_logged_in()`, `current_user()`, `has_permission()`.

### Keringanan keamanan

- `Auth::attempt()` memakai hash dummy saat akun tidak ditemukan agar waktu respons relatif seragam (mengurangi enumerasi akun).
- `login_attempts` dipakai untuk pembatasan percobaan; keberhasilan login tidak dihitung sebagai kegagalan.
- `Auth::checkTimeout()` membatasi sesi absolut 12 jam.
- Setelah login, token CSRF di-rotasi (`Csrf::regenerate()`).

## Yang dibangun pada batch 3

### Pelanggan

- `src/controllers/PelangganController.php` — daftar/filter/paginasi, detail + jumlah kegiatan, tambah/ubah, soft delete, impor CSV, dan ekspor CSV.
- `src/lib/PelangganImport.php` — parser header fleksibel (nama Indonesia atau kolom DB), deteksi delimiter via `CsvReader`, normalisasi literal `null`, upsert per `id_pelanggan` atau `nomor_meter`, pembuatan ID bila kosong, dan transaksi per impor.
- `templates/pelanggan/index.php`, `form.php`, `import.php`, `show.php`.
- Soft delete: `deleted_at` diisi; pelanggan tidak dihapus fisik agar riwayat kegiatan tetap utuh.
- Import dibatasi 20 MB; baris bermasalah dicatat ke log aplikasi, tidak menghentikan baris valid lain.

### Master instansi/subsistem

- `src/controllers/InstansiController.php` — CRUD instansi untuk superadmin; nonaktifkan instansi (status `nonaktif`) alih-alih hapus fisik karena ada FK ke pelanggan/subsistem.
- `src/controllers/SubsistemController.php` — CRUD subsistem; status aktif/nonaktif; cakupan instansi diperiksa.
- Rute master dipisahkan dari `/instansi` (halaman pemilihan instansi pengguna) menjadi `/master/instansi` dan `/master/subsistem`.

### Pengguna

- `src/controllers/UserController.php` — daftar/filter, tambah/ubah, nonaktifkan user.
- Aturan: superadmin boleh mengelola semua role; admin hanya `staff`/`petugas`; staff hanya `petugas`; petugas tidak memiliki akses user.
- Proteksi: user tidak dapat mengubah role/status dirinya sendiri; admin tidak dapat mengubah role superadmin; nonaktifkan superadmin terakhir ditolak; email global unique.

### Template dan navigasi

- `templates/instansi/*`, `templates/subsistem/*`, `templates/user/*`.
- Navbar kondisional menurut permission (`pelanggan.view`, `instansi.view`, `subsistem.view`, `user.view`).
- `templates/layout.php` ditambahkan link master/pelanggan/user tanpa membuka akses untuk role yang tidak mempunyai permission.

## Yang dibangun pada batch 4

### Kegiatan

- `src/controllers/KegiatanController.php` — index dengan filter tanggal/jenis/petugas/pelanggan, form multi-bagian, detail, edit, soft delete, dan export CSV rentang.
- `src/lib/KegiatanService.php` — inti berbagi web/API: resolusi pelanggan, jenis kegiatan, petugas, penyimpanan foto, transaksi insert/update, dan snapshot data pelanggan.
- `templates/kegiatan/index.php`, `form.php`, `show.php`.
- Form mencakup bagian pelanggan & tanggal, GPS, kondisi box/meter/SR/shuntrip/pembatas, pengukuran tegangan/arus/kWh/error, pergantian modem, 10 kolom foto, dan catatan.
- Foto disimpan `uploads/kegiatan/` dengan nama server-side; baris `file_attachments` mencatat metadata. Foto baru pada edit menggantikan path lama dan file lama dihapus.
- Upload memvalidasi MIME, ukuran (10 MB), dan dimensi lewat `UploadService`; `.htaccess` di upload directory menolak eksekusi PHP.
- GPS browser memakai `app.js` (`data-gps`); lokasi tetap opsional.

## Yang dibangun pada batch 5

### API v1

- `src/lib/ApiAuth.php` — autentikasi `Authorization: Bearer`, hash SHA-256 token, refresh rotation, revoke, rate limit per menit, dan cek permission instansi.
- `src/lib/ApiResponse.php` — envelope `success/data/meta` dan `success/error` standar.
- `src/controllers/ApiAuthController.php` — `POST /auth/login`, `/auth/refresh`, `/auth/logout`, `GET /auth/me`, `GET /instances`.
- `src/controllers/ApiCustomerController.php` — list/show/create/PATCH/soft-delete/import/export pelanggan.
- `src/controllers/ApiActivityController.php` — list/show/create/PATCH/soft-delete kegiatan, upload foto terpisah, daftar foto, export CSV, jenis kegiatan, dan daftar staff/petugas.
- Token dibuat dengan access token 24 jam dan refresh token 30 hari; plaintext hanya dikirim sekali, `api_tokens` menyimpan hash.
- Endpoint sinkronisasi batch (`/sync/push`, `/sync/pull`) belum diimplementasikan dan tetap direncanakan.

### Template dan navigasi

- Navbar ditambah link “Kegiatan” yang dibatasi `has_permission('kegiatan.view')`.
- `app.css` sudah menyediakan `photo-grid`, `photo-slot`, dan `remove-photo`; `app.js` menyediakan preview file, hapus file, dan tombol GPS.

## Verifikasi yang dilakukan

1. **SQL parse:** `sqlfluff parse --dialect mysql` pada `db/schema.sql` dan `db/seed.sql` selesai tanpa error sintaks; 21 `create_table_statement` di schema.
2. **PHP parse:** seluruh file `.php` (src, public, tools, templates) diparse dengan tree-sitter PHP; tidak ada node `ERROR`/missing.
3. **Integritas seed:** dicek 34 permission, 4 role, 3 instansi, 4 subsistem, 11 jenis kegiatan, 7 data type, dan 105 data row; semua field `data_rows` untuk kegiatan/pelanggan ada pada kolom tabel target.
4. **Analisis CSV:** konfirmasi header 64/19/18 kolom, pembatas `;`, 772/352/19.298 baris data; diekstrak nilai dropdown utama (jenis kegiatan, tarif, kondisi, shuntrip, pembatas, pemakaian).
5. **OCR screenshot:** 80 area teks berhasil dibaca; digunakan untuk memetakan bagian form dan field. Label tertentu masih memerlukan konfirmasi visual (lihat `docs/form-field-mapping.md`).
6. **Batch 3:** seluruh 57 file PHP diparse ulang setelah modul baru ditambahkan; tetap 0 node `ERROR`/missing. Pemeriksaan manual: mode `insert` pada `PelangganImport` melewati baris yang sudah ada, sedangkan mode `upsert` tetap memperbarui; rute `/master/*` tidak bertabrakan dengan `/instansi`.
7. **Batch 4:** 67 file PHP diparse ulang; 0 node `ERROR`/missing. Pemeriksaan manual: rute `/kegiatan/export` dan `/kegiatan/{id}` tidak bertabrakan karena rute statis diregistrasi lebih dulu; foto memakai `UploadService` dan `file_attachments`.
8. **Batch 5:** 67 file PHP tetap ter-parse. Pemeriksaan manual: `ApiAuth` memakai `api_tokens` + `users`; endpoint statis (`customers/export`, `customers/import`, `activities/export`, `activities/{id}/photos`) diregistrasi sebelum pola `{id}` untuk menghindari kecocokan salah.

## Verifikasi yang belum dilakukan

- Belum ada runtime PHP/MySQL di sandbox untuk menjalankan installer, migrasi, atau smoke test web. Parse SQL dan PHP hanya memeriksa sintaksis, bukan perilaku runtime.
- Belum ada uji integrasi dengan MariaDB sungguhan; `tools/verify_install.php` dirancang untuk dijalankan di host target setelah instalasi.
- Belum ada uji upload file, CSRF, session, atau query prepared statement pada database live.
- Alur login/logout, pembatasan percobaan, permintaan permission, dan pemilihan instansi hanya divalidasi secara statis (parse tree-sitter); belum pernah dieksekusi karena sandbox tidak menyediakan PHP.
- Ukuran/performa pada 19.298 baris import belum diuji (harus tetap berjalan dalam transaksi dan memory wajar).
- Alur import `PelangganImport` belum dieksekusi pada MariaDB; pemetaan header, pembuatan ID `P-<instansi>-<counter>`, dan deteksi duplikat hanya divalidasi lewat pembacaan kode dan parse statis.
- Modul master-data, `KegiatanController`, dan `ApiActivityController` belum diuji runtime; asumsi `Database::insert()` mengembalikan ID baru belum dikonfirmasi di environment target.
- `ApiAuth` belum dieksekusi pada MariaDB; query token, rotasi refresh, dan `api_rate_limits` hanya divalidasi secara statis.
- Upload foto dan validasi MIME/dimensi belum diuji pada file sungguhan karena sandbox tidak menyediakan PHP runtime.

## Keputusan desain yang diambil

- **Satu database** bernama default `amr_lisna`; nama bisa dikonfigurasi `.env`.
- **String ID**: `id_pelanggan`, `nomor_meter`, `nomor_modem`, `gsm` disimpan sebagai teks; tidak ada konversi float/scientific notation.
- **Pembatas CSV**: mendukung `;` default dan deteksi otomatis; file referensi memakai `;`.
- **Soft delete** untuk data bisnis; penghapusan fisik hanya maintenance.
- **Superadmin `instansi_id = NULL`** = akses semua instansi; role lain wajib instansi.
- **File path relatif ke `public/`** (`uploads/...`) untuk memudahkan pindah host.
- **Token API disimpan hash**; plaintext tidak pernah masuk database.
- **`data_types`/`data_rows` dipertahankan** sebagai metadata form; field tambahan `group`, `width`, `placeholder`.

## Risiko & catatan data

- `No BA` pada export kadang berisi koordinat; perlu pemisahan saat migrasi.
- `Kode Box`/`Nomor Map` pada export berisi string `"null"`; normalisasi ke NULL.
- `ID Pel` pada export dalam notasi ilmiah; harus ditangani sebagai string.
- Ada baris kosong dan baris with only `AMRISASI` di file pelanggan; importer harus melewati baris kosong dan mempertahankan baris tidak kosong.
- `Berkas` pada export kegiatan kosong; path berkas pelanggan tidak selalu terisi.
- Varian huruf besar/kecil pada jenis kegiatan (`pemeriksaan` vs `Pemeriksaan`) sudah dinormalisasi pada seed; importer master harus case-insensitive.
- Label foto OCR belum 100% pasti; dokumen pemetaan menandai bagian yang perlu dicek manual.

## Langkah berikutnya yang direkomendasikan

1. Konfirmasi review skema `db/schema.sql` dan pemetaan field `docs/form-field-mapping.md`.
2. Batch 2 (selesai): login/logout, sesi, CSRF enforcement, RBAC + scope instansi, pemilihan instansi/subsistem, dashboard.
3. Batch 3 (selesai): pelanggan (CRUD + import/export), CRUD user, dan master instansi/subsistem.
4. Batch 4 (selesai): form kegiatan multi-bagian, upload foto, GPS, export rentang.
5. Batch 5 (selesai): endpoint API v1 inti — login/token, pelanggan, kegiatan, foto, export.
6. Fase berikutnya: sinkronisasi batch `/sync/push` dan `/sync/pull`, laporan dedikat, lalu tool konsolidasi legacy.

## Catatan teknis environment

- Sandbox tidak menyediakan PHP CLI/MySQL server; paket `php-cli`/`mariadb-server` tidak terpasang dan tidak dapat diinstal melalui repositori yang tersedia. Verifikasi dilakukan secara statis (parse SQL/PHP, inspeksi seed) agar tidak mengklaim smoke test yang belum dijalankan.
- OCR screenshot menggunakan RapidOCR; output 80 area teks. File `UI mobile apps.jpg` tidak bisa diperiksa secara visual oleh agent, sehingga label yang ambigu ditandai di dokumentasi.
