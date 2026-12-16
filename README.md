# AMR dan Assesment Lisna

Aplikasi web native PHP (tanpa framework) untuk mencatat, memantau, dan melaporkan kegiatan lapangan listrik/kWh meter, serta mengelola data pelanggan dan instansi. Aplikasi ini dirancang sebagai **fallback web** ketika aplikasi Android/API mengalami gangguan, dan menyediakan **API JSON v1** untuk dikembangkan menjadi klien Android.

## 1. Ringkasan

- **Satu database tunggal** (`amr_lisna` secara default) melayani banyak instansi dan subsistem. Tidak dibuat database terpisah per instansi.
- **Master instansi/subsistem** dikelola superadmin; pengguna memilih instansi dan subsistem saat login, dengan validasi hak akses.
- **Empat role**: `superadmin`, `admin`, `staff`, dan `petugas`. Superadmin memandang semua instansi; role lain dibatasi ke instansi miliknya.
- **Modul utama**: autentikasi dan sesi, pelanggan (CRUD + import/export CSV), kegiatan lapangan (form multi-bagian, GPS, foto, soft delete, export rentang), master instansi/subsistem, pengguna, dashboard, audit log, dan health check.
- **API v1**: login token, daftar instansi, CRUD pelanggan, CRUD kegiatan, upload foto, dan export CSV untuk Android.
- **Foto** disimpan relatif ke `public/uploads/` dengan nama file server-side; konten tidak dieksekusi.

> Status implementasi: modul web dan inti API v1 sudah berjalan. Sinkronisasi batch `/api/v1/sync/*` dan laporan dedikat belum diimplementasikan. Tool konsolidasi database legacy belum dibuat; dokumentasi strateginya ada di [`docs/legacy-consolidation.md`](docs/legacy-consolidation.md).

## 2. Persyaratan

- PHP **8.2+** dengan ekstensi `pdo_mysql`, `fileinfo`, `json`, dan `session`. `gd`/`mbstring` opsional; validasi dimensi gambar memakai `getimagesize()`.
- MySQL 8.x atau MariaDB 10.6+; database `utf8mb4`.
- Web server Apache/Nginx dengan document root ke folder `public/`.
- Izin tulis pada `public/uploads/` dan `storage/` (untuk log dan file export sementara).
- Tidak perlu Composer atau framework tambahan.

Contoh konfigurasi `.env`:

```env
APP_ENV=production
APP_DEBUG=0
APP_TIMEZONE=Asia/Jakarta
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=amr_lisna
DB_USER=amr_user
DB_PASSWORD='********'
DB_CHARSET=utf8mb4
SESSION_NAME=AMRLISNA_SESS
SESSION_COOKIE_SECURE=auto
```

`SESSION_COOKIE_SECURE=auto` menyetel cookie Secure otomatis saat request HTTPS. Gunakan `1` di lingkungan production yang selalu HTTPS.

## 3. Struktur Folder

| Folder/file | Penjelasan |
|---|---|
| `./` | Root proyek. `routes.php` mendaftarkan seluruh rute; `design.md` dan `progress.md` menyimpan desain dan catatan batch; `README.md` adalah dokumen ini. |
| `public/` | **Document root** yang sebaiknya diajukan ke web server. Berisi `index.php` sebagai front controller, `assets/` (CSS/JS/gambar), `uploads/` (foto dan file), dan `.htaccess` untuk routing/keamanan. |
| `public/index.php` | Satu titik masuk untuk semua rute non-static. Memetakan request ke router, menjalankan controller, dan menangkap exception. |
| `src/` | Kode aplikasi. `bootstrap.php` memuat konfigurasi/session/autoload; `config/app.php` konfigurasi aplikasi; `controllers/` use case web/API; `lib/` helper dan service; `http/` request, response, router, validasi HTTP; `database/Database.php` wrapper PDO singleton. |
| `templates/` | View HTML pure. Tidak ada query SQL di dalam template; data disuapkan oleh controller. |
| `db/` | `schema.sql` (21 tabel), `seed.sql` (role, permission, instansi, subsistem, tarif, jenis kegiatan, settings), dan `seed_data.sql` (definisi field form). |
| `tools/` | Skrip CLI one-shot: `install.php` (buat database + skema + seed + superadmin), `verify_install.php` (cek tabel/kolom/seed), `create_admin.php` (buat/perbarui superadmin), `health.php` (health check terminal). |
| `storage/` | Runtime: `storage/logs/` untuk log aplikasi dan `storage/exports/` untuk file CSV sementara. Folder ini dikecualikan dari Git. |
| `docs/` | Dokumentasi teknis: arsitektur, database, kontrak API, pemetaan field form, dan strategi konsolidasi legacy. |
| `.gitignore` | Mengabaikan `.env`, log, export, dan file upload agar kredensial/data tidak masuk repository. |

## 4. Cara Instalasi

### 4.1 Siapkan database

Buat database dengan karakter `utf8mb4`, misal:

```sql
CREATE DATABASE amr_lisna CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'amr_user'@'localhost' IDENTIFIED BY 'password-ku';
GRANT ALL PRIVILEGES ON amr_lisna.* TO 'amr_user'@'localhost';
FLUSH PRIVILEGES;
```

Anda juga dapat membiarkan installer membuat database otomatis (lihat 4.3).

### 4.4 Kloning kode

```bash
git clone https://github.com/pikselan/amr-assesment.git
cd amr-assesment
```

Buat file `.env` dengan nilai koneksi database. File ini sengaja tidak disertakan di repository.

### 4.5 Jalankan installer

Cara yang direkomendasikan:

```bash
php tools/install.php \
  --host=127.0.0.1 \
  --port=3306 \
  --database=amr_lisna \
  --user=amr_user \
  --password='password-ku' \
  --admin-email=superadmin@example.com \
  --admin-password='password-admin-minimal-8' \
  --write-env
```

Installer akan:
1. membuat database jika belum ada;
2. menjalankan `db/schema.sql`;
3. menjalankan `db/seed.sql` dan `db/seed_data.sql`;
4. membuat/memperbarui satu akun superadmin;
5. menulis `.env` (kecuali `--no-env`).

> Pada `cmd.exe` Windows, tanda kutip tunggal `'...'` bukan pembatas shell; nilainya akan termasuk karakter kutip. Untuk password tanpa karakter khusus, gunakan `--password=laragon` atau `--password="laragon"`. Contoh benar: `--password=laragon --admin-password=12345678`.

Flag berguna:

| Flag | Fungsi |
|---|---|
| `--dry-run` | Menampilkan ringkasan tanpa menulis apa pun. |
| `--force` | **Berisiko**: menghapus tabel yang ada sebelum memasang ulang skema. Gunakan hanya saat memang ingin mengatur ulang database. |
| `--write-env` | Paksa tulis/perbarui `.env`. |
| `--no-env` | Jangan menulis `.env`; konfigurasi diserahkan manual. |

Setelah installer selesai, verifikasi:

```bash
php tools/verify_install.php
php tools/health.php
```

Atau buka `/health` dan `/health.json` di browser.

### 4.6 Instalasi manual (tanpa installer)

Jika database sudah tersedia dan ingin mengendalikan langkahnya sendiri:

```bash
mysql -u amr_user -p amr_lisna < db/schema.sql
mysql -u amr_user -p amr_lisna < db/seed.sql
mysql -u amr_user -p amr_lisna < db/seed_data.sql
```

Buat `.env` sesuai 4.4 **sebelum** membuat akun, karena skrip CLI membaca konfigurasi database dari file itu. Lalu:

```bash
php tools/create_admin.php superadmin@example.com 'password-admin-minimal-8'
```

Pastikan `schema_version` berisi `1.0.0` (seed akan mengisinya) dan `verify_install.php` berjalan tanpa error.

### 4.7 Konfigurasi web server

Document root harus mengarah ke `public/`, bukan ke root proyek. Contoh konfigurasi Nginx:

```nginx
server {
    listen 80;
    server_name amr.example.com;
    root /var/www/amr-assesment/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~* /uploads/.*\.php$ { deny all; }
}
```

Untuk Apache, aktifkan `mod_rewrite` dan pastikan `public/.htaccess` terbaca. Pastikan `.env` tidak terletak di bawah document root atau diblokir; dalam instalasi standar `.env` berada di root proyek, di luar `public/`.

### 4.8 Izin direktori

```bash
mkdir -p storage/logs storage/exports public/uploads
chmod -R 775 storage public/uploads
```

Direktori upload tidak boleh executable. File `.env` sebaiknya mode `600`.

## 5. Import Data

Aplikasi menyediakan dua jalur utama: import CSV untuk pelanggan, dan entri satu-per-satu untuk kegiatan. Tidak ada tombol import massal untuk laporan kegiatan; untuk migrasi besar, gunakan prosedur konsolidasi di bagian 8.

### 5.1 Import pelanggan melalui web

1. Masuk sebagai role yang punya permission `pelanggan.import` (superadmin, admin, atau staff).
2. Buka `/pelanggan/import`.
3. Pilih file CSV/teks maksimal **20 MB**.
4. Pilih mode:
   - `upsert` (default): baris yang cocok diperbarui;
   - `insert`: baris yang sudah ada dilewati.
5. Setelah proses selesai, tinjau ringkasan `total`, `inserted`, `updated`, `skipped`, dan baris bermasalah yang dicatat log.

Format file mengikuti header Indonesian atau Inggris. Kolom penting: `ID Pel` / `id_pelanggan`, `Nama Pelanggan` / `nama`, `Nomor Meter`, `Tarif`, `Daya`, `Alamat`, `Nomor Modem`, `Nomor GSM`, `Kode Box`, `Nomor Map`. Delimiter dideteksi otomatis (`;`, `,`, tab, atau `|`). Nilai literal `null` pada CSV lama dikonversi ke NULL/empty. Import dijalankan per instansi; `id_pelanggan` bersifat unik per instansi.

### 5.2 Import pelanggan melalui API

`POST /api/v1/customers/import` dengan `multipart/form-data`, field `file`, dan opsi `mode=upsert|insert`. Lihat [`docs/api.md`](docs/api.md) untuk contoh payload dan respons.

### 5.3 Entri kegiatan

Kegiatan dibuat melalui form web `/kegiatan/baru` atau `POST /api/v1/activities`. Satu request mencatat satu kegiatan; tidak ada endpoint impor massal. Untuk volume besar dari database lama, gunakan prosedur staging pada bagian 8 atau tulis script konsumsi API sesuai batas dan validasi endpoint.

### 5.4 Impor dump SQL eksternal

Jika Anda memiliki dump database aplikasi yang sudah kompatibel, impor dengan klien MySQL:

```bash
mysql -u amr_user -p amr_lisna < dump-amr-lisna.sql
```

Pastikan dump memanggil skema yang kompatibel dengan `db/schema.sql` (atau memuat `CREATE TABLE` sendiri). Jangan menjalankan `tools/install.php --force` setelah impor, karena itu akan menghapus tabel dan data yang ada. Selalu lakukan backup terlebih dahulu.

## 6. Cara Penggunaan

1. Buka `https://domain-anda/login` dan masuk dengan akun superadmin yang dibuat installer. Seed tidak membuat akun login otomatis.
2. Jika akun superadmin memiliki lebih dari satu instansi, pilih instansi/subsistem di `/instansi`; akun role instansi biasanya otomatis dipilih.
3. Seed menyediakan 3 instansi placeholder (Lisna Teluknaga, Lisna Cikupa, Lisna Banten Utara) dan 4 subsistem. Sesuaikan nama/kontak di `/master/instansi` dan `/master/subsistem` setelah login.
3. Dashboard utama berada di `/home`; menu navigasi muncul sesuai permission.
4. **Pelanggan**: `/pelanggan` untuk daftar/filter; `/pelanggan/baru` untuk menambah; `/pelanggan/{id}` untuk detail; `/pelanggan/import` dan `/pelanggan/export` untuk CSV.
5. **Kegiatan**: `/kegiatan` untuk daftar/filter; `/kegiatan/baru` untuk laporan baru; `/kegiatan/{id}` untuk detail; `/kegiatan/{id}/edit` untuk mengubah; aksi hapus memakai soft delete.
6. **Master data**: `/master/instansi`, `/master/subsistem`, dan `/user` (hanya superadmin/role yang memilikinya).
7. **Health**: `/health` (HTML), `/health.json`, dan `/api/v1/health` (JSON).

Saat mengisi form kegiatan, field foto dapat diunggah sebelum menyimpan; file baru menggantikan foto lama pada kolom yang sama setelah update berhasil. Aksi hapus pada kegiatan/pelanggan bersifat soft delete: baris tetap ada untuk riwayat, tetapi hilang dari daftar.

## 7. Daftar API v1

Semua endpoint kecuali health memerlukan header `Authorization: Bearer <access_token>`. Format respons mengikuti envelope `success/data/meta`; error `success/error` dengan code HTTP yang jelas.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/v1/health` | Health check JSON; HTTP 503 jika DB/tabel bermasalah. |
| POST | `/api/v1/auth/login` | Login dengan `email` dan `password`; mengembalikan access/refresh token. |
| POST | `/api/v1/auth/refresh` | Rotasi token dengan refresh token. |
| POST | `/api/v1/auth/logout` | Cabut access token; HTTP 204. |
| GET | `/api/v1/auth/me` | Profil user, role, instansi, dan permission. |
| GET | `/api/v1/instances` | Daftar instansi + subsistem yang dapat diakses. |
| GET | `/api/v1/activity-types` | Daftar jenis kegiatan aktif. |
| GET | `/api/v1/staff` | Daftar petugas/staff untuk pemilihan kegiatan. |
| GET | `/api/v1/customers` | Daftar pelanggan dengan paginasi dan filter. |
| GET | `/api/v1/customers/{id}` | Detail pelanggan + jumlah kegiatan. |
| POST | `/api/v1/customers` | Membuat pelanggan; HTTP 201. |
| PATCH | `/api/v1/customers/{id}` | Partial update; field yang tidak ada dipertahankan. |
| DELETE | `/api/v1/customers/{id}` | Soft delete; HTTP 204. |
| POST | `/api/v1/customers/import` | Impor CSV pelanggan; multipart. |
| GET | `/api/v1/customers/export` | Ekspor CSV pelanggan; superadmin dapat mengekspor semua instansi. |
| GET | `/api/v1/activities` | Daftar kegiatan dengan filter tanggal, pelanggan, jenis, petugas, dan `no_ba`. |
| GET | `/api/v1/activities/{id}` | Detail kegiatan termasuk peta foto. |
| POST | `/api/v1/activities` | Membuat kegiatan; JSON + foto opsional multipart. |
| PATCH | `/api/v1/activities/{id}` | Partial update; foto baru menggantikan foto lama. |
| DELETE | `/api/v1/activities/{id}` | Soft delete; HTTP 204. |
| POST | `/api/v1/activities/{id}/photos` | Upload satu foto pada kolom foto tertentu. |
| GET | `/api/v1/activities/{id}/photos` | Daftar path foto kegiatan. |
| GET | `/api/v1/activities/export` | Ekspor CSV 64 kolom berdasarkan rentang/filter. |

Catatan: body JSON dibatasi **1 MB**; file foto maksimal **10 MB** per file; file impor CSV maksimal **20 MB**. Detail kontrak, contoh request/response, dan tabel status code ada di [`docs/api.md`](docs/api.md).

## 8. Import Database Lama ke Database Baru

Aplikasi baru menggantikan beberapa database legacy (`lisnateluknaga_amr`, `lisnacikupa_amr`, `lisnacikupa_assesment`, `lisnabanterutara_amr`) dengan satu database. Strategi lengkapnya tercantum dalam [`docs/legacy-consolidation.md`](docs/legacy-consolidation.md). Pada versi ini belum ada tool CLI otomatis (`tools/consolidate.php`); langkah di bawah adalah prosedur manual/bertahap yang aman.

### 8.1 Prinsip

1. **Baca-saja pada sumber.** Jangan mengubah skema atau data database lama.
2. **Satu database tujuan.** Semua baris masuk ke database baru, dengan `instansi_id` dan `subsistem_id` yang ditetapkan per sumber.
3. **Master dulu.** Urutan: `instansi` → `subsistem` → `pelanggans` → `data_kegiatans` → file upload.
4. **Jangan menggabungkan ID numerik mentah.** Empat database sumber memakai `AUTO_INCREMENT` terpisah; `id = 100` di sumber A dan sumber B bukan record yang sama. Gunakan ID baru di database tujuan.
5. **ID eksternal dipertahankan.** `pelanggans.id_pelanggan` menyimpan ID pelanggan sumber sebagai string; `data_kegiatans.no_ba` menyimpan nomor BA. Keduanya bukan foreign key ke tabel sumber.
6. **Pemetaan `pelanggan_id`.** Sebelum insert kegiatan, petakan `pelanggan_id` sumber ke `pelanggans.id` baru lewat kombinasi `(instansi_id, id_pelanggan)` (atau `nomor_meter` sebagai fallback), lalu isi `data_kegiatans.pelanggan_id`.
7. **Bukan field bisnis dari framework.** `jobs`, `failed_jobs`, `migrations`, `oauth_*`, `password_resets`, `sessions`, `cache`, dan `api_tokens` sumber tidak dipindahkan. Password tidak boleh dipindahkan; buat ulang akun di aplikasi baru.

### 8.2 Langkah praktis

1. **Inventarisasi** tabel dan kolom tiap database sumber; identifikasi tabel laporan, pelanggan, master, dan file foto.
2. **Ekspor staging** tabel sumber ke area staging (CSV/Parquet atau database staging terpisah), dengan menambah kolom `source_instansi` agar tidak hilang saat digabung.
3. **Normalisasi** nilai: potong spasi, ubah literal `"null"` menjadi NULL, jabarkan `VA` tetap sebagai teks, dan normalisasi nama jenis kegiatan agar case-insensitive.
4. **Buat master tujuan** lewat installer atau SQL: baris `instansi` dan `subsistem` yang sesuai (nama/kode dapat disesuai di halaman Master).
5. **Muat pelanggan** lewat `/pelanggan/import` atau API impor, memakai `id_pelanggan` sebagai kunci. Jika ID pelanggan sumber kosong, impor akan membuat ID berbentuk `P-<instansi>-<counter>`; catat pemetaan tersebut.
6. **Muat kegiatan** per batch. Untuk setiap baris, tentukan `pelanggan_id` baru, `instansi_id`, `kegiatan_id`, dan snapshot field pelanggan. Jika kolom `no_ba` sumber berisi koordinat (misal `-6.233418,106.522042`), pisahkan nilainya ke `koordinat`; jangan memasukkannya sebagai nomor BA.
7. **Pindahkan file** dari sumber ke area `public/uploads/` (misal `uploads/kegiatan/...` untuk foto kegiatan; untuk berkas pelanggan, gunakan konvensi path relatif yang sudah ada pada kolom `berkas`, misal `uploads/pelanggan/...`). Perbarui path relatif pada baris yang sesuai; jangan menghapus file sumber.
8. **Verifikasi** jumlah baris per tabel, orphanisheck (`pelanggan_id` harus ada di `pelanggans`), ketersediaan file, dan sample manual 10 laporan sebelum memperkenalkan data ke pengguna.

### 8.3 Catatan penting

- `data_kegiatans` tidak memiliki unique key pada `no_ba`; satu BA dapat memiliki beberapa catatan. Jangan menghapus duplikat secara otomatis sebelum membandingkan isi laporan.
- `subsistem_id` pada kegiatan bersifat nullable. Saat memuat dari sumber yang tidak memilikinya, isi dari pemetaan instansi/subsistem yang telah ditentukan.
- `petugas_id` dapat NULL untuk data historis; nama petugas disimpan terpisah di kolom snapshot (`petugas`).
- Untuk rollback, karena migrasi bersifat append, aman mengembalikan database dari backup atau menandai batch dengan soft delete; jangan menghapus seluruh tabel produksi.

## 9. Troubleshooting

| Gejala | Cek |
|---|---|
| Halaman 404 untuk semua route | Document root harus `public/`, bukan root proyek. |
| 500 pada form | Lihat `storage/logs/app.log`; cek juga konfigurasi `.env` dan koneksi database. |
| Upload gagal | Pastikan `public/uploads/` writable, file JPG/PNG/WEBP, dan ukuran ≤ 10 MB. |
| Import gagal | Pastikan file ≤ 20 MB, header dapat dipetakan, dan kolom `Nama Pelanggan`/`ID Pel`/`Nomor Meter` tercantum minimal satu. |
| Token API 401 | Periksa header `Authorization: Bearer`, kedaluwarsa token, dan status instansi/akun. |
| Duplikat ID pelanggan | `id_pelanggan` unik per instansi; periksa apakah impor memakai ID yang sama di instansi berbeda atau memilih mode yang tepat. |

## 10. Dokumentasi Terkait

- [`design.md`](design.md) — prinsip desain, model data, matriks role, dan rencana batch.
- [`docs/arsitektur.md`](docs/arsitektur.md) — modul, alur request, dan hubungan antar-modul.
- [`docs/database.md`](docs/database.md) — dictionary tabel, kunci, dan aturan kualitas data.
- [`docs/api.md`](docs/api.md) — kontrak API v1 lengkap.
- [`docs/form-field-mapping.md`](docs/form-field-mapping.md) — pemetaan field dari screenshot OCR.
- [`docs/legacy-consolidation.md`](docs/legacy-consolidation.md) — strategi pemindahan database legacy.
- [`progress.md`](progress.md) — catatan batch dan status implementasi.
