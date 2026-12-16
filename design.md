# AMR dan Assesment Lisna — Design & Plan

> Versi dokumentasi: 1.0 (batch 1 — fondasi & skema)
> Status: rancangan implementasi untuk aplikasi web PHP native + MySQL/MariaDB, dengan API v1 untuk Android.

## 1. Ringkasan

`AMR dan Assesment Lisna` adalah aplikasi web untuk mencatat, memantau, dan melaporkan kegiatan lapangan listrik/kWh meter. Aplikasi ini menggantikan pendekatan beberapa database terpisah (`lisnateluknaga_amr`, `lisnacikupa_amr`, `lisnacikupa_assesment`, `lisnabanterutara_amr`) dengan **satu database tunggal** yang menampung semua instansi dan subsistem.

Tujuan utama:

1. Satu database, banyak instansi/subsistem, tanpa membuat database baru per organisasi.
2. Form laporan kegiatan yang kompatibel dengan isi data lapangan lama (termasuk snapshot pelanggan dan foto).
3. Fallback web yang siap digunakan bila aplikasi Android/API sedang gangguan.
4. API JSON yang aman untuk dikembangkan menjadi aplikasi Android.
5. Role & hak akses yang jelas: superadmin, admin instansi, staff instansi, petugas lapangan.
6. Import/export data pelanggan dan laporan kegiatan sesuai format CSV yang sudah dipakai.

Aplikasi dibangun dengan **PHP native tanpa framework** (PHP 8.2+), PDO prepared statements, dan struktur MVC ringan. Tidak ada Composer/framework sebagai ketergantungan wajib; source code mudah dipindah host dan didiagnosis.

## 2. Ruang lingkup

### Included (batch plan)

- Fondasi aplikasi, konfigurasi, bootstrap, router, response, validasi, CSRF, session, logger.
- Skema database tunggal dan seed master (instansi/subsistem, role, permission, jenis kegiatan, field form).
- Installer CLI untuk membuat database, tabel, seed, dan akun superadmin.
- Health check operator (`/health`).
- Modul autentikasi dan RBAC.
- Master instansi/subsistem dan akun pengguna.
- CRUD + import/export pelanggan.
- Form kegiatan, upload foto, GPS, CRUD + export rentang tanggal.
- API v1 untuk Android.
- Tool konsolidasi database legacy.
- Dokumentasi arsitektur, database, API, dan pemetaan field.

### Not included / dipisahkan

- Aplikasi Android sendiri (hanya API dan dokumentasinya).
- Migrasi otomatis file fisik legacy tanpa konfigurasi path; tool konsolidasi membutuhkan path/akses database legacy.
- Fitur payment, billing, atau manajemen tagihan listrik yang tidak ada di cakupan AMR.
- Framework frontend berat; UI memakai HTML/CSS/JS native.

## 3. Prinsip desain

- **Single source of truth**: satu database, satu skema; instansi/subsistem adalah data, bukan database terpisah.
- **Snapshot historis**: kegiatan menyimpan salinan nama/alamat/nomor meter pelanggan pada saat laporan dibuat, agar laporan lama tidak berubah jika data pelanggan diubah.
- **Role-based + scope**: permission granular (misal `pelanggan.import`) ditambah scope instansi. UI boleh menyembunyikan tombol, tetapi server selalu memeriksa.
- **API-first**: operasi inti dibangun sebagai fungsi/service yang dapat dipakai web dan API, bukan duplikasi logika.
- **Fail-safe web**: form web adalah fallback; upload foto dan submit tidak bergantung pada koneksi Android.
- **Keamanan by default**: prepared statements, CSRF, session hardening, validasi input, whitelist upload, path traversal protection, audit log.
- **Kompatibilitas data**: kolom lama dipertahankan; field baru ditambahkan dengan nullable untuk menghindari kehilangan data saat migrasi.

## 4. Arsitektur umum

```
Browser / Android
        |
        | HTTPS
        v
public/index.php  (front controller)
        |
        v
Router  ->  Controller  ->  Service/Repository (PDO)
        |                         |
        |                         +--> MySQL/MariaDB (satu database)
        |
        +--> View/Template (HTML) atau JSON (API)
```

Komponen utama:

| Lapisan | File | Tanggung jawab |
|---|---|---|
| Bootstrap | `src/bootstrap.php` | Konstanta, `.env`, timezone, autoload, session, error handler |
| Konfigurasi | `src/config/app.php`, `src/lib/Env.php`, `src/lib/Config.php` | Konfigurasi environment dan akses nilai |
| HTTP | `src/http/Request.php`, `Response.php`, `Router.php`, `HttpException.php` | Parsing request, routing, respons, status code |
| Business helpers | `src/lib/Validator.php`, `Csrf.php`, `Pagination.php`, `UploadService.php`, `ExportService.php`, `CsvReader.php` | Validasi, keamanan form, pagination, file, CSV |
| Data access | `src/database/Database.php` | Koneksi PDO, prepared statements, transaksi |
| Controller | `src/controllers/*` | Orkestrasi use case; logika tipis |
| View | `templates/*` | HTML; tidak mengandung query database |
| CLI/tool | `tools/*` | Installer, health check, pembuatan akun, konsolidasi |

Front controller `public/index.php` menerima semua request non-static, memetakan path ke controller, dan menangani `HttpException`. File statis (CSS, JS, gambar, upload) tetap disajikan langsung oleh web server.

## 5. Model data utama

Skema lengkap ada di `db/schema.sql`; seed master di `db/seed.sql`; definisi field form di `db/seed_data.sql`.

Tabel master:

- `instansi` — organisasi/instansi (kode unik, nama, kontak, logo, status).
- `subsistem` — sub-sistem operasi per instansi (misal AMR, Assesment); dropdown pilihan saat login.
- `roles` — `superadmin`, `admin`, `staff`, `petugas`.
- `users` — akun; `role_id` adalah role utama, `instansi_id` nullable (superadmin = NULL = semua instansi).
- `user_roles` — peran tambahan (optional).
- `permissions` + `permission_role` — daftar kunci permission granular dan pemberian per role.
- `tarif` — kode tarif B1/B2/...; `pelanggans.tarif_daya` tetap teks untuk kompatibilitas.
- `kegiatans` — master jenis kegiatan lapangan (Restart Modem, Ganti Modem, ...).
- `kegiatan_instansi` — ketersediaan jenis kegiatan per instansi (optional).

Tabel transaksi:

- `pelanggans` — data pelanggan per instansi; `id_pelanggan` adalah ID eksternal (string), `nomor_meter` disimpan sebagai teks.
- `data_kegiatans` — laporan kegiatan; kolom legacy dipertahankan, ditambah `instansi_id`, `subsistem_id`, `petugas_id`, `user_id`, `jenis_kegiatan`, `tanggal_kegiatan`, `pergantian_modem`, `error_kwh`, `error_ct_r/s/t`.
- `data_types` + `data_rows` — metadata field form yang diwarisi; dipakai untuk membentuk form pelanggan dan kegiatan. Kolom `group`, `width`, `placeholder` ditambahkan untuk tata letak.
- `settings` — pengaturan runtime (logo, upload, CSV, pagination, keamanan, API).
- `schema_version` — versi skema terpasang.
- `file_attachments` — katalog file upload (audit/referensi).
- `audit_logs` — jejak aktivitas penting.
- `api_tokens` — token API; token plaintext tidak disimpan, hanya SHA-256.
- `api_rate_limits` — jendela rate limit per token.
- `login_attempts` — audit/lockout percobaan login.

Relasi inti:

- `instansi 1 ── N subsistem`
- `instansi 1 ── N pelanggans`
- `instansi 1 ── N data_kegiatans`
- `pelanggans 1 ── N data_kegiatans`
- `kegiatans 1 ── N data_kegiatans`
- `users 1 ── N data_kegiatans` (petugas/user aksi)
- `roles N ── M permissions` melalui `permission_role`

Soft delete: `pelanggans`, `kegiatans`, `data_kegiatans`, `users` memiliki `deleted_at`. Query listing harus memeriksa `deleted_at IS NULL`; penghapusan fisik hanya melalui maintenance.

## 6. Konsolidasi database legacy

Pemetaan awal berdasarkan nama database yang diberikan:

| Database legacy | Instansi | Subsistem | Catatan |
|---|---|---|---|
| `lisnateluknaga_amr` | Lisna Teluknaga | AMR | Satu subsistem |
| `lisnacikupa_amr` | Lisna Cikupa | AMR | Instansi yang sama dengan Assesment |
| `lisnacikupa_assesment` | Lisna Cikupa | Assesment | Subsistem kedua di instansi yang sama |
| `lisnabanterutara_amr` | Lisna Banten Utara | AMR | Satu subsistem |

Urutan konsolidasi yang aman:

1. Buat database `amr_lisna` dan tabel baru.
2. Masukkan `instansi` + `subsistem` (seed atau peta konfigurasi).
3. Pindah akun/role dari database sumber; cek duplikat email; tetapkan `instansi_id`.
4. Pindah `pelanggans`; buat peta `legacy_id -> new_id` per instansi.
5. Pindah master `kegiatans`; peta `legacy_kegiatan_id -> new_kegiatan_id` berdasarkan nama/jenis.
6. Pindah `data_kegiatans` dalam transaksi per batch: ganti `pelanggan_id`, `kegiatan_id`, `user_id`; isi `instansi_id`, `jenis_kegiatan` snapshot.
7. Salin file upload; update path di `foto_*` dan `berkas` jika perlu.
8. Verifikasi jumlah per tabel per instansi; jalankan smoke test web/API.
9. Buka read-only database lama sebagai arsip; arahkan aplikasi ke database baru.

Tabel legacy yang tidak dibawa: `jobs`, `failed_jobs`, `migrations`, `oauth_*`, `password_resets`, `menu_items`, `menus`, `translations`, `data_kegiatans_before`, view `v_data_kegiatans`. Tabel-tabel tersebut merupakan infrastruktur framework/backup, bukan data bisnis. `data_kegiatans_before` dapat dipertahankan sebagai arsip fisik jika diperlukan.

Penting: `data_kegiatans.kegiatan_id` pada dump merujuk ke master `kegiatans`, bukan Nomor BA. `no_ba` adalah kolom terpisah. Di data export, kolom `No BA` terkadang berisi koordinat (misal `-6.233418,106.522042`); pada aplikasi baru koordinat harus masuk `koordinat`/`Lokasi GPS`, bukan `no_ba`. Tool migrasi memindahkan nilai berbentuk koordinat ke `koordinat` jika kolom tersebut kosong.

## 7. Form Data Kegiatan

Tata letak form diturunkan dari screenshot `UI mobile apps.jpg` melalui OCR. Form dibagi menjadi beberapa bagian: Data Pelanggan, Data Box, Data Kegiatan, Data Kondisi, Pengukuran Tegangan, Pengukuran Arus, Stand KWH Meter, Pengukuran Error, Nomor Segel/Catatan, dan Upload Foto.

Pemetaan field lengkap — termasuk label foto yang sedikit ambigu — ada di [`docs/form-field-mapping.md`](docs/form-field-mapping.md). Ringkasan:

- Bagian pelanggan: pemilih pelanggan, nama, alamat, tarif/daya, nomor meter, nomor modem, nomor GSM.
- Bagian box: kode box, nomor map (ditambah nomor box/urut untuk kompatibilitas export).
- Bagian kegiatan: jenis kegiatan, no BA, lokasi GPS, tanggal, petugas.
- Bagian pergantian modem (conditional): nomor/merk/tipe modem baru, provider GSM baru, nomor GSM baru.
- Bagian kondisi: kondisi box/meter/SR, shuntrip, pembatas, pemakaian, merk/arus pembatas, ratio CT, cosphi.
- Bagian pengukuran: tegangan R/S/T, arus R/S/T, WBP/LWBP1/LWBP2, total, kVarh, error KWH/CT.
- Bagian catatan: pintu luar atas/bawah, terminal kWh, modem, peruntukan, kesimpulan.
- Bagian foto: KWH, MCB, box/app, BA, bangunan, modem, modem/adaptor lama, error CT, sesudah, fasor.

Validasi utama:

- `pelanggan_id` wajib; jika pelanggan baru, form memungkinkan input inline dan menyimpan pelanggan baru.
- `jenis_kegiatan` wajib dan harus aktif untuk instansi.
- `no_ba` tidak wajib unik (satu BA bisa punya beberapa catatan/updates), tetapi harus dijaga format konsisten.
- `tanggal_kegiatan` default hari ini; tidak boleh jauh di masa depan tanpa flag ekspor.
- Angka fisik: 0 atau positif; `cosphi` 0–1; tegangan/arus tidak negatif.
- Foto: JPG/PNG/WEBP, maksimum 10 MB, maksimum 10 foto per kegiatan; nama file digenerate server.
- Koordinat: format `latitude,longitude`; validasi rentang -90..90 dan -180..180.
- Field snapshot pelanggan (nama/alamat/meter/modem/GSM) diisi otomatis dari pelanggan; dapat diedit untuk pelanggan baru.

## 8. Role & hak akses

| Tindakan | superadmin | admin | staff | petugas |
|---|---|---|---|---|
| Lihat dashboard/laporan | Semua instansi | Instansi sendiri | Instansi sendiri | Instansi sendiri |
| Kelola instansi/subsistem | Ya | Lihat | Lihat | Lihat |
| Kelola jenis kegiatan | Ya | Lihat/ubah? (disarankan hanya superadmin) | Lihat | Lihat |
| Pelanggan: lihat | Semua | Own | Own | Own (read-only) |
| Pelanggan: create/update | Ya | Ya | Ya | Tidak |
| Pelanggan: delete | Ya | Ya | Tidak | Tidak |
| Pelanggan: import/export | Ya | Ya | Import/export | Tidak |
| Kegiatan: lihat | Semua | Own | Own | Own |
| Kegiatan: create/update | Ya | Ya | Ya | Ya |
| Kegiatan: delete | Ya | Ya | Ya | Tidak |
| Kegiatan: export | Ya | Ya | Ya | Ya |
| User: lihat/create/update/delete | Semua | Own (tidak boleh superadmin) | Create petugas own | Tidak |
| Audit log | Semua | Own | Tidak | Tidak |
| API token | Ya | Token sendiri | Token sendiri | Token sendiri |

Catatan: `admin` tidak harus bisa mengubah role superadmin; pembuatan user oleh staff dibatasi ke role `petugas`; validasi ini dilakukan di controller, bukan hanya di UI. Superadmin memiliki `instansi_id = NULL` dan melihat semua instansi. Admin/staff/petugas wajib memiliki `instansi_id`.

## 9. Import/export CSV

File referensi yang diterima:

- `export_semua_data_pelanggan.csv` — 352 baris, header 19 kolom, pembatas `;`.
- `import_data_pelanggan_terbaru.csv` — 19.298 baris, header 18 kolom, pembatas `;`.
- `export_data_kegiatan_range_tanggal.csv` — 772 baris, header 64 kolom, pembatas `;`.

**Catatan penting:** meskipun permintaan menyebut “comma delimited”, file aktual menggunakan `;` sebagai pembatas. Aplikasi mendeteksi pembatas secara otomatis (`;`, `,`, tab, `|`) dan tetap mendukung koma sebagai opsi. Export menggunakan `;` secara default agar kompatibel dengan file lama, dengan BOM UTF-8 agar Excel membuka teks Indonesia dengan benar.

Format export pelanggan (19 kolom, tanpa perubahan urutan):

`No, ID Pel, Nama Pelanggan, Alamat, Tarif, Daya, Nomor Meter, Merk Meter, Tipe Meter, Nomor Modem, Merk Modem, Tipe Modem, Provider GSM, Nomor GSM, Berkas, Nomor Box, Nomor Urut, Kode Box, Nomor Map`.

Untuk ekspor lintas instansi oleh superadmin, tersedia opsi menambah kolom `Instansi` (tanpa mengubah format default per instansi). Kolom `ID Pel` dan `Nomor Meter`/`Nomor Modem` selalu diekspor sebagai teks; tidak memakai notasi ilmiah (`5.664E+11`) meski Excel tetap boleh menampilkannya saat dibuka.

Import pelanggan:

- Pemetaan header Inggris/Indonesia: `NAME`→nama, `ADDRESS`→alamat, `TARIF`→tarif_daya, `DAYA`→daya, `NO METER`→nomor_meter, `NO COMM DEVICE`→nomor_modem, `NO SIM`→gsm, `KODE BOX`→kode_box, `NOMOR MAP`→nomor_map.
- Upsert berdasarkan `ID Pelanggan` bila ada; jika tidak, berdasarkan `nomor_meter` dalam instansi. Baris tanpa keduanya tetap dipertahankan dengan ID kosong (peringkat manual).
- Normalisasi: trim, hilangkan string `null`/`NULL` pada alamat, jabarkan `VA` tetap sebagai teks, jangan mengubah leading zero.
- Dry-run opsional; laporan baris gagal ditulis ke log; transaksi rollback jika error fatal.
- Duplikat di dalam file: baris terakhir menang untuk ID meter yang sama, atau dicatat sebagai konflik tergantung kebijakan; dokumentasi alurnya tercantum di `docs/database.md`.

Export kegiatan rentang tanggal:

- Header 64 kolom sesuai file referensi, dengan `No` sebagai nomor baris.
- Filter `instansi_id`, `tanggal_kegiatan` antara `dari` dan `sampai` (inclusive), opsional `pelanggan_id`, `jenis_kegiatan`, `petugas_id`.
- Kolom `Jenis Kegiatan` memakai snapshot `jenis_kegiatan`; jika kosong, fallback ke master `kegiatans.jenis`.
- Kolom `Nama Pelanggan`, `Alamat`, dan data meter/modem bisa berasal dari snapshot kegiatan atau join ke `pelanggans`; export mengutamakan snapshot agar laporan historis tidak berubah.

## 10. File upload & penyimpanan

- Root upload: `public/uploads/` (relative path disimpan di database, misal `uploads/kegiatan/LISNATELUKNAGA/2026/08/kegiatan_12345_foto_kwh_....jpg`).
- Subdirektori: `kegiatan/{instansi}/{yyyy}/{mm}/`, `pelanggan/{instansi}/{yyyy}/{mm}/`, `instansi/{kode}/`.
- Nama file baru: `{entitas}_{id}_{YYYYmmdd_His}_{6 karakter acak}.{ext}`; ekstensi berasal dari MIME yang dideteksi, bukan dari nama asli.
- File lama dipertahankan nama asli selama memungkinkan; migrasi tidak mengganti path tanpa perlu.
- Whitelist: JPG, PNG, WEBP (foto); PDF/JPG/PNG untuk berkas pelanggan jika diperlukan. SVG tidak diizinkan karena risiko XSS.
- Validasi: `finfo` MIME, `getimagesize`, ukuran, dimensi maksimum; `move_uploaded_file`; izin 0644; `.htaccess` di direktori upload menolak eksekusi PHP.
- Path traversal: semua path relatif dinormalisasi; `..` dan absolute path ditolak; operasi hapus/rename memverifikasi root uploads.
- EXIF: opsional; default tidak menghapus. Dokumentasikan kebijakan privasi sebelum fitur publik.

## 11. API v1 untuk Android

Prinsip:

- Base URL `/api/v1`; konten `application/json`; charset UTF-8.
- Autentikasi Bearer token; token access 24 jam, refresh 30 hari (konfigurasi di `settings`).
- Token disimpan sebagai hash SHA-256; plaintext hanya dikirim sekali saat login/refresh.
- Status code eksplisit: 200/201/204, 400, 401, 403, 404, 409, 413, 415, 422, 429, 500.
- Envelope error: `{success:false,error:{code,message,details?}}` (details hanya pada 422); sukses: `{success:true,data:...}` (kecuali 204).
- Scope instansi diperiksa server-side; token milik user admin/staff/petugas hanya mengakses instansinya.
- Endpoint inti (rencana): login/refresh/logout, list instansi/subsistem, CRUD pelanggan, import/export pelanggan, CRUD kegiatan, upload foto, export kegiatan rentang, sinkronisasi batch untuk mode offline.

Dokumen kontrak lengkap — termasuk contoh request/response dan aturan validasi — ada di [`docs/api.md`](docs/api.md). Batch 1 hanya mengimplementasikan `GET /api/v1/health`; endpoint lain disebutkan sebagai kontrak yang akan dibangun pada batch 5.

## 12. Keamanan

- Password: `password_hash()` (Argon2id/bcrypt sesuai runtime); tidak ada plaintext.
- Session: cookie HttpOnly, SameSite=Lax, Secure otomatis di HTTPS, `use_strict_mode=1`, regenerate ID saat login.
- CSRF: token per sesi untuk semua POST form; verifikasi `hash_equals`.
- SQL injection: seluruh query menggunakan prepared statements; table/column dinamis hanya dari allowlist internal.
- XSS: output dilewat `htmlspecialchars()`; input dijaga validasi.
- Upload: whitelist MIME/ekstensi, ukuran, dimensi, nama file server-side, jalur dibatasi.
- Rate limit: login lockout + API rate limit per token.
- Audit: operasi create/update/delete/data export penting dicatat (implementation ditargetkan batch 2–5).
- File sensitif: `/health` tidak memasukkan kredensial; error produksi tidak menampilkan stack trace.

## 13. Plan batch

| Batch | Fokus | Hasil utama | Status |
|---|---|---|---|
| 1 | Fondasi & skema | Struktur project, skema tunggal, seed, installer, health, landing, dokumentasi | **Selesai (dokumen ini)** |
| 2 | Autentikasi & RBAC | Login, logout, session, CSRF enforcement, middleware role/scope, halaman pilih instansi/subsistem, dashboard | **Selesai (lihat `progress.md`)** |
| 3 | Master instansi/subsistem, user & pelanggan | CRUD master, CRUD user, CRUD pelanggan + import/export CSV | **Selesai (lihat `progress.md`)** |
| 4 | Kegiatan | Form multi-bagian, upload foto, GPS, CRUD, export rentang | **Selesai (lihat `progress.md`)** |
| 5 | API v1 inti | Login/token, pelanggan, kegiatan, foto, export JSON/CSV | **Selesai (lihat `progress.md`); sync & laporan mendalam belum** |
| 6 | Konsolidasi legacy | Tool migrasi, pemetaan ID, salin file, verifikasi, rollback | Belum |
| 7 | Hardening & deployment | Test end-to-end, backup/restore, hardening, deployment guide | Belum |

Setiap batch tetap diakhiri ringkasan dan pembaruan dokumen. Pengecekan batch 6 (finalisasi, audit keamanan, verifikasi ulang) selesai dan batch tersebut sudah dikirim ke repository setelah disetujui; perubahan kecil pascainisiasi tetap di-commit langsung ke cabang yang sama.

## 14. Asumsi & pertanyaan terbuka

1. Nama instansi/kontak pada seed bersifat placeholder; sesuaikan di Master setelah login.
2. Path upload legacy belum diketahui dari dump; tool konsolidasi membutuhkan konfigurasi `file_root` per database.
3. Label foto tertentu dari OCR ambigu (`Foto Modem/Adaptor`, `Foto Fasor`); konfirmasi visual diperlukan sebelum finalisasi label.
4. `data_box` pada dump belum jelas arti; di form dipetakan ke “Jenis Box”, sementara `kode_box` tetap kolom kode.
5. `Berkas` pada export kegiatan kosong dalam sampel; diketahui sebagai path berkas pelanggan.
6. `ID Pel` pada export tampil dalam notasi ilmiah karena pembukaan Excel; aplikasi menyimpan dan mengekspor sebagai string.
7. `No BA` pada export kadang berisi koordinat; migrasi memisahkan keduanya.
8. Apakah `data_kegiatans.user_id` adalah user yang membuat atau petugas? Pada skema baru, `user_id` = user aksi, `petugas_id` = petugas yang ditugaskan; keduanya dapat berbeda.
9. Apakah `daya` harus numerik? Disimpan sebagai teks agar nilai “16500 VA” tidak kehilangan satuan; validasi angka tetap diterapkan pada input.
10. Batas penyimpanan/kuota foto belum diketahui; default 10 MB × 10 foto per kegiatan.

## 15. Peta dokumentasi

- [`docs/arsitektur.md`](docs/arsitektur.md) — modul, alur request, ERD, relasi antar-modul.
- [`docs/database.md`](docs/database.md) — dictionary tabel, kunci, aturan kualitas data, backup.
- [`docs/api.md`](docs/api.md) — kontrak API v1 lengkap (autentikasi, pelanggan, kegiatan, sinkronisasi, kode error).
- [`docs/form-field-mapping.md`](docs/form-field-mapping.md) — pemetaan label OCR ke kolom, termasuk label yang masih ambigu.
- [`docs/legacy-consolidation.md`](docs/legacy-consolidation.md) — strategi dan verifikasi pemindahan dari database sumber.
- [`progress.md`](progress.md) — catatan batch dan status implementasi.

## 16. Perintah berguna

```bash
# Instalasi (contoh)
php tools/install.php \
  --host=127.0.0.1 --port=3306 \
  --database=amr_lisna --user=amr_user --password='***' \
  --admin-email=superadmin@example.com --admin-password='***'

# Pemeriksaan kesehatan
php tools/health.php

# Verifikasi tabel/kolom/seed
php tools/verify_install.php

# Jalankan web server PHP untuk pengujian lokal
php -S localhost:8080 -t public
```
