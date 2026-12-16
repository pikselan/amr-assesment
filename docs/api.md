# API v1 — Kontrak untuk Aplikasi Android

> Status: endpoint inti batch 5 sudah diimplementasikan dan menjalani hardening pada batch 6 (PATCH parsial, CSRF web, batas body JSON, pembersihan file foto); sinkronisasi batch (`/sync/push`, `/sync/pull`) tetap menjadi fase berikutnya.

## 1. Konvensi umum

- Base URL: `/api/v1`.
- Format: `application/json; charset=utf-8`.
- Semua request harus HTTPS; token dikirim via header:
  ```http
  Authorization: Bearer <access_token>
  Accept: application/json
  X-Request-Id: <opsional, untuk tracing>
  ```
- Request body JSON untuk operasi biasa; multipart/form-data untuk upload foto.
- Body JSON dibatasi 1 MB; payload foto dibatasi 10 MB per file (lihat bagian upload).
- Timestamp ISO-8601, misal `2026-08-01T00:34:04+07:00`; field tanggal legacy tetap `Y-m-d`.
- Pagination: `page` (default 1), `per_page` (default 25, maksimum 100). Response meta:
  ```json
  {
    "success": true,
    "data": [],
    "meta": { "page": 1, "per_page": 25, "total": 132, "last_page": 6 }
  }
  ```
- Filter umum: `search`, `status`, `tarif`, `jenis_kegiatan`, `petugas_id`, `from`, `to`.
- Envelope sukses:
  ```json
  { "success": true, "data": {}, "meta": {} }
  ```
- Envelope error:
  ```json
  {
    "success": false,
    "error": {
      "code": "VALIDATION_ERROR",
      "message": "Data tidak valid.",
      "details": { "no_ba": ["wajib diisi"] }
    }
  }
  ```
  `details` muncul pada `422` berisi petunjuk per-field (misal `{"no_ba": ["wajib diisi"]}`); pada status lain bidang ini dihilangkan.

## 2. Autentikasi

### `POST /api/v1/auth/login`

Request:
```json
{
  "email": "user@instansi.example",
  "password": "********",
  "subsistem_id": 3
}
```
`subsistem_id` opsional; jika kosong dan user punya lebih dari satu pilihan, respons `202` dengan daftar pilihan (atau respons 200 + `selection_required: true`). Untuk simplifikasi awal, login dapat langsung memilih subsistem default user.

Respons sukses:
```json
{
  "success": true,
  "data": {
    "access_token": "opaque-token-...",
    "refresh_token": "opaque-refresh-...",
    "token_type": "Bearer",
    "expires_in": 86400,
    "user": {
      "id": 12,
      "name": "Nama Pengguna",
      "email": "user@instansi.example",
      "role": "petugas",
      "instansi": { "id": 1, "kode": "LISNATELUKNAGA", "nama": "Lisna Teluknaga" },
      "subsistem": { "id": 1, "nama": "AMR - Teluknaga" }
    }
  }
}
```
Token plaintext hanya dikirim saat ini; database menyimpan hash. Token pengguna yang instansinya dinonaktifkan (atau akun nonaktif) dikembalikan `401 UNAUTHENTICATED`; superadmin tanpa instansi tetap valid.

### `POST /api/v1/auth/refresh`

Request:
```json
{ "refresh_token": "opaque-refresh-..." }
```
Respons: pasangan token baru; refresh token lama dicabut (rotation).

### `POST /api/v1/auth/logout`

Request: `{ "refresh_token": "..." }` atau hanya access token. Respons `204`. Token/refresh dicabut.

### `GET /api/v1/auth/me`

Respons user, role, instansi, subsistem, permission ringkas.

### `GET /api/v1/instances`

Respons daftar `instansi` + `subsistem` yang dapat diakses. Digunakan halaman pilih instansi Android.

## 3. Endpoint pelanggan

Semua endpoint memerlukan token dan cek scope instansi.

- `GET /api/v1/customers`
  Query: `page`, `per_page`, `search`, `status`, `tarif`, `nomor_meter`.
  Respons daftar pelanggan lengkap (termasuk alamat); untuk konsumsi ringan dapat memilih field via aplikasi klien.
- `GET /api/v1/customers/{id}` — detail + ringkasan jumlah kegiatan.
- `POST /api/v1/customers` — create. Payload:
  ```json
  {
    "id_pelanggan": "546401377028",
    "nama": "AJAN B OTANG",
    "alamat": "KP KAWARON ILIR",
    "telepon": "081234567890",
    "tarif_daya": "B2",
    "daya": "16500",
    "nomor_meter": "24331744805",
    "merk_meter": "WASION",
    "type_meter": "AMETER300",
    "nomor_modem": "866496078405589",
    "merk_modem": "SANXING",
    "type_modem": "CSI21P",
    "gsm": "0859199852930",
    "provider": "XL",
    "nomor_box": "546401377028",
    "nomor_urut": "",
    "kode_box": "",
    "nomor_map": ""
  }
  ```
  Respons `201` dengan resource.
- `PATCH /api/v1/customers/{id}` — partial update; hanya field yang dilewatkan yang diubah, field yang tidak ada dipertahankan. Gunakan `null` untuk menghapus nilai pada kolom nullable; `status` tidak boleh `null` (422). `nama` tidak wajib pada PATCH.
- `DELETE /api/v1/customers/{id}` — soft delete; respons `204`; laporan historis yang sudah tertaut tetap dipertahankan. Endpoint tidak menghapus fisik pelanggan.
- `POST /api/v1/customers/import` — multipart `file` CSV; query/body `mode=upsert|insert` (default `upsert`); respons jumlah inserted/updated/skipped/error. Pesan baris gagal tidak memuat detail SQL internal.
- `GET /api/v1/customers/export` — CSV; query `instansi_id` opsional (superadmin dapat memilih instansi tertentu; tanpa query = semua instansi).

## 4. Endpoint kegiatan

- `GET /api/v1/activities`
  Query: `page`, `per_page`, `from`, `to`, `pelanggan_id`, `jenis_kegiatan`, `petugas_id`, `no_ba`.
  Superadmin dapat menambah `instansi_id`; role lain selalu dibatasi ke instansi miliknya.
- `GET /api/v1/activities/{id}` — detail lengkap termasuk path foto.
- `POST /api/v1/activities` — create. Body JSON + foto optional multipart. Kolom:
  - wajib: `pelanggan_id` (angka internal) **atau** `id_pelanggan` (string eksternal); `kegiatan_id` **atau** `jenis_kegiatan`; `tanggal_kegiatan`;
  - opsional: `no_ba`, `koordinat`, `petugas_id`, `kondisi_*`, `pembatas`, `arus_*`, `tegangan_*`, `wbp`, `lwbp1`, `lwbp2`, `total`, `kvarh`, `error_kwh`, `error_ct_r/s/t`, `input_tegangan`, `pintu_luar_atas/bawah`, `terminal_kwh`, `modem`, `peruntukan`, `kesimpulan`, `nomor_modem_baru`, `merk_modem_baru`, `type_modem_baru`, `provider_baru`, `gsm_baru`.
  - foto: `foto_kwh`, `foto_mcb`, `foto_box_app`, `foto_modem`, `foto_ba`, `foto_bangunan`, `foto_1`..`foto_4` (multipart).
- `PATCH /api/v1/activities/{id}` — partial update; hanya field yang dilewatkan yang diubah. Field foto baru menggantikan path lama; file lama dihapus setelah update berhasil. Gunakan `null` pada kolom nullable untuk mengembalikan nilai kosong.
- `DELETE /api/v1/activities/{id}` — soft delete; `204`.
- `POST /api/v1/activities/{id}/photos` — upload satu foto dengan field name; response path baru.
- `GET /api/v1/activities/{id}/photos` — daftar path foto (tidak stream byte; URL bisa dibangun dari `/uploads/...`).
- `GET /api/v1/activities/export` — CSV 64 kolom; query `from`, `to`, `jenis_kegiatan`, `pelanggan_id`, `petugas_id`, `no_ba`, `instansi_id`; hanya role dengan `kegiatan.export`.
- `GET /api/v1/activity-types` — daftar `kegiatans` aktif; digunakan untuk dropdown.
- `GET /api/v1/staff` — daftar petugas/staff yang bisa dipilih (role petugas/staff, instansi sama).

Contoh create minimal:
```json
{
  "pelanggan_id": 123,
  "jenis_kegiatan": 2,
  "no_ba": "11082",
  "tanggal_kegiatan": "2026-08-01T09:27:00+07:00",
  "koordinat": "-6.233418,106.522042",
  "kondisi_box": "Baik",
  "kondisi_meter": "Baik",
  "shuntrip": "Tidak Terpasang",
  "pembatas": "MCB",
  "merek_pembatas": "ABB",
  "arus_pembatas": 25,
  "ratio_ct": "1x",
  "cosphi": 0.99,
  "tegangan_r": 232,
  "tegangan_s": 231,
  "tegangan_t": 228,
  "arus_r": 9.71,
  "arus_s": 0,
  "arus_t": 9.16,
  "peruntukan": "Gudang",
  "kesimpulan": "Restart modem via GSM",
  "petugas_id": 5
}
```

## 5. Sinkronisasi Android

Untuk lapangan dengan koneksi tidak stabil, rencana menyertakan:

- `POST /api/v1/sync/push` — menerima array kegiatan (atau batch `{activities:[...]}`) dengan idempotency key; server mengimbau baris duplikat berdasarkan kombinasi `instansi_id + no_ba + pelanggan_id + tanggal_kegiatan` atau `client_id`.
- `GET /api/v1/sync/pull?since=2026-08-01T00:00:00%2B07:00&page=1` — perubahan setelah timestamp; mengembalikan kegiatan dan pelanggan yang berubah.
- `client_id` (UUID per perangkat) disimpan sebagai metadata temporal/audit, bukan kolom bisnis utama.

Sinkronisasi tidak menggantikan validasi per-endpoint; setiap payload tetap melewati aturan yang sama.

## 6. Kode status dan error

| HTTP | Kode error | Kapan |
|---|---|---|
| 400 | `INVALID_REQUEST` / `INVALID_JSON` | Body/query tidak valid |
| 401 | `UNAUTHENTICATED` | Token tidak ada/kedaluwarsa |
| 403 | `FORBIDDEN` / `CSRF_TOKEN_INVALID` | Token valid tetapi tidak punya izin |
| 404 | `NOT_FOUND` | Resource tidak ditemukan |
| 409 | `CONFLICT` / `DUPLICATE` | Konflik unik atau status transisi |
| 413 | `PAYLOAD_TOO_LARGE` | File/body melebihi batas (body JSON 1 MB, foto 10 MB, CSV impor 20 MB) |
| 415 | `UNSUPPORTED_MEDIA_TYPE` | Konten bukan JSON/multipart yang diizinkan |
| 422 | `VALIDATION_ERROR` | Field tidak valid |
| 429 | `RATE_LIMITED` | Melebihi kuota per menit |
| 500 | `INTERNAL_ERROR` | Kesalahan server |

`WWW-Authenticate: Bearer` ditambahkan pada 401. Error 500 tidak menyertakan stack trace/query.

## 7. Keamanan

- Token di-hash SHA-256; database tidak menyimpan plaintext.
- Access token 24 jam; refresh 30 hari; rotation pada refresh.
- Rate limit default 120 request/menit per token; dapat dikonfigurasi.
- Scope instansi diperiksa pada setiap endpoint; token petugas tidak dapat mengakses pelanggan/kegiatan instansi lain.
- Validasi field memakai aturan yang sama dengan web; konten diseragamkan.
- Upload: MIME whitelist (`image/jpeg`, `image/png`, `image/webp`), ukuran maksimum 10 MB, dimensi maksimum 8192 px, nama file server-side, path relatif; tidak ada eksekusi file upload. File lama pada kolom foto yang sama dihapus setelah update berhasil.
- CSV export: sel BOM UTF-8, delimiter `;`; sel yang diawali `=`, `+`, atau `@` diawali apostrof untuk mencegah formula injection saat dibuka di spreadsheet.

## 8. Endpoint yang terimplementasi

| Method | Path | Autentikasi | Keterangan |
|---|---|---|---|
| GET | `/api/v1/health` | Tidak | Health check JSON; `success` false + HTTP 503 jika DB/tabel bermasalah |
| POST | `/api/v1/auth/login` | Tidak | Login, menerima `email`, `password`, `subsistem_id` opsional; mengembalikan access/refresh token |
| POST | `/api/v1/auth/refresh` | Refresh token | Rotasi token; refresh token lama dicabut |
| POST | `/api/v1/auth/logout` | Access token | Mencabut access token; HTTP 204 |
| GET | `/api/v1/auth/me` | Access token | Profil user, role, instansi, dan daftar permission |
| GET | `/api/v1/instances` | Access token | Daftar instansi beserta subsistem yang dapat diakses |
| GET | `/api/v1/activity-types` | Access token | Daftar `kegiatans` aktif (`kegiatan_jenis.view`) |
| GET | `/api/v1/staff` | Access token | Daftar petugas/staff; opsional filter `instansi_id` |
| GET | `/api/v1/customers` | Access token | Daftar pelanggan dengan `page`, `per_page`, `search`, `status`, `tarif`, `nomor_meter` |
| GET | `/api/v1/customers/{id}` | Access token | Detail pelanggan + `kegiatan_count` |
| POST | `/api/v1/customers` | Access token | Create pelanggan; HTTP 201 |
| PATCH | `/api/v1/customers/{id}` | Access token | Partial update; kolom kosong diabaikan, `null` menghapus nilai |
| DELETE | `/api/v1/customers/{id}` | Access token | Soft delete; HTTP 204 |
| POST | `/api/v1/customers/import` | Access token | Multipart `file` CSV; query/body `mode=upsert|insert` |
| GET | `/api/v1/customers/export` | Access token | CSV; scope instansi atau semua untuk superadmin |
| GET | `/api/v1/activities` | Access token | Daftar kegiatan dengan `from`, `to`, `pelanggan_id`, `jenis_kegiatan`, `petugas_id`, `no_ba` |
| GET | `/api/v1/activities/{id}` | Access token | Detail lengkap + map foto (`photos`) |
| POST | `/api/v1/activities` | Access token | Create kegiatan; HTTP 201; body JSON, foto multipart |
| PATCH | `/api/v1/activities/{id}` | Access token | Partial update; upload foto baru menggantikan path lama |
| DELETE | `/api/v1/activities/{id}` | Access token | Soft delete; HTTP 204 |
| POST | `/api/v1/activities/{id}/photos` | Access token | Upload satu foto; `field` menentukan kolom, default `foto_1` |
| GET | `/api/v1/activities/{id}/photos` | Access token | Daftar path/URL foto tanpa streaming byte |
| GET | `/api/v1/activities/export` | Access token | CSV 64 kolom dengan filter tanggal/jenis |

Web session (batch 2) memakai cookie `AMRLISNA_SESS` untuk `/login`, `/logout`, `/instansi`, `/home`; endpoint API memakai `Authorization: Bearer`. Keduanya berbagi tabel yang sama tetapi sesi terpisah.

Catatan implementasi batch 5:
- Token plaintext hanya dikirim saat login/refresh; database menyimpan SHA-256 hash (`api_tokens.token_hash`, `refresh_token_hash`).
- Access token default 24 jam, refresh 30 hari, rotasi pada refresh, rate limit default 120 request/menit per token.
- Endpoint API belum menyertakan `/sync/push` dan `/sync/pull`; sinkronisasi batch masih menjadi langkah berikutnya.

## 9. Catatan integrasi web ↔ API

- Aplikasi web dan API v1 memakai tabel yang sama (`users`, `pelanggan`, `data_kegiatans`, `audit_logs`).
- Token API disimpan berupa hash; web session tidak menyimpan token di browser selain cookie HttpOnly.
- Endpoint API yang mengubah data harus menulis `audit_logs` dengan `action` yang sama seperti web (misal `kegiatan.create`).
- Untuk konsistensi, aturan validasi field di `Validator` digunakan kembali oleh endpoint API; konversi input JSON ke array data dengan `Request::jsonBody()`.
