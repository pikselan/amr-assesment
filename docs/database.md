# Dokumentasi Database

Skema dasar: [`db/schema.sql`](../db/schema.sql). Seed master: [`db/seed.sql`](../db/seed.sql). Definisi field: [`db/seed_data.sql`](../db/seed_data.sql).

## 1. Ketentuan umum

- Database default `amr_lisna`; nama dapat diubah di `.env`.
- MySQL 8.x / MariaDB 10.6+; InnoDB; `utf8mb4_unicode_ci`.
- Waktu (`DATETIME`) disimpan tanpa zona; aplikasi menggunakan `Asia/Jakarta` untuk tampilan dan input.
- Soft delete melalui `deleted_at`; daftar tetap harus memfilter `deleted_at IS NULL`.
- ID internal `BIGINT UNSIGNED`; ID eksternal pelanggan (`id_pelanggan`) `VARCHAR`.
- Path file disimpan relatif terhadap `public/` (misal `uploads/kegiatan/...`).

## 2. Tabel master

### `instansi`

Organisasi/instansi. Satu baris = satu unit organisasi yang bisa memiliki subsistem dan pelanggan tersendiri.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `kode` | varchar(50) | Kode unik; digunakan di path/API |
| `nama` | varchar(150) | Nama tampilan |
| `alamat`, `telepon`, `email` | text/varchar | Kontak |
| `logo_path` | varchar(255) | Path relatif ke logo instansi; fallback logo aplikasi |
| `status` | enum aktif/nonaktif | Instansi nonaktif tetap ada tetapi tidak dipilih |
| `urutan` | int | Urutan tampilan |
| `created_by` | bigint unsigned | Referensi audit ke `users`; sengaja tanpa FK karena `instansi` dibuat sebelum `users`. |
| `created_at`, `updated_at` | datetime | Audit |

### `subsistem`

Sub-sistem operasi di dalam satu instansi. Contoh: AMR dan Assesment pada Lisna Cikupa.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `instansi_id` | bigint unsigned | FK `instansi`; wajib |
| `kode` | varchar(50) | Unik global |
| `nama` | varchar(150) | Nama dropdown |
| `deskripsi` | text | Opsional |
| `status` | enum | Aktif/nonaktif |
| `urutan` | int | Urutan dalam instansi |

### `roles`, `users`, `user_roles`

`roles`: `superadmin`, `admin`, `staff`, `petugas`.

`users`:
- `role_id` = role utama; superadmin = role 1 (dibaca melalui `roles.name`, bukan ID keras).
- `instansi_id` nullable; superadmin NULL; admin/staff/petugas wajib.
- `password` = hash; `status`; `last_login_at`; `last_login_ip`.
- `avatar` path relatif; default `users/default.png`.

`user_roles` adalah relasi tambahan; tidak digunakan sebagai pengganti `users.role_id`.

### `permissions` dan `permission_role`

`permissions.key` contoh: `pelanggan.import`, `kegiatan.export`, `instansi.create`. `permission_role` memberi key tersebut ke role. Superadmin mendapat semua key; role lain hanya sebagian (lihat matriks di `design.md`).

### `tarif`

Master dropdown tarif (`B1`, `B2`, ..., `S2K`, `L`). Kolom `pelanggans.tarif_daya` dan `data_kegiatans.tarif_daya` tetap `VARCHAR` agar nilai historis tidak berubah.

### `kegiatans` dan `kegiatan_instansi`

`kegiatans`: master jenis kegiatan (`jenis` unik, `kategori`, `is_active`). Seed memuat 11 jenis yang dinormalisasi dari data export. `kegiatan_instansi` opsional untuk membatasi ketersediaan per instansi.

## 3. Tabel pelanggan

### `pelanggans`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned | PK internal |
| `instansi_id` | bigint unsigned | FK instansi; wajib |
| `id_pelanggan` | varchar(100) | ID eksternal; unik per instansi |
| `nama`, `alamat`, `telepon` | varchar/text | Data kontak |
| `tarif_daya` | varchar(30) | Kode tarif |
| `daya` | varchar(30) | Contoh `23000` atau `16500 VA` |
| `nomor_meter` | varchar(60) | Simpan sebagai teks |
| `merk_meter`, `type_meter` | varchar(80) | Peralatan |
| `nomor_modem`, `merk_modem`, `type_modem` | varchar | Modem |
| `gsm`, `provider` | varchar | Nomor SIM / provider |
| `berkas` | varchar(500) | Path file pelanggan |
| `nomor_box`, `nomor_urut`, `kode_box`, `nomor_map` | varchar | Data box |
| `status` | enum aktif/nonaktif | |
| `created_by`, `updated_by` | bigint unsigned | FK users |
| `created_at`, `updated_at`, `deleted_at` | datetime | |

Index: `(instansi_id, id_pelanggan)` unique; `(instansi_id)`, `(nomor_meter)`, `(nama)`, `(status)`.

## 4. Tabel kegiatan

### `data_kegiatans`

Satu baris = satu laporan/catatan kegiatan lapangan. Kolom legacy dipertahankan; kolom baru ditambahkan.

Kolom identitas dan pembungkusan:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `instansi_id` | bigint unsigned | FK instansi; wajib |
| `subsistem_id` | bigint unsigned | FK subsistem; nullable |
| `petugas_id` | bigint unsigned | FK users; petugas yang ditugaskan |
| `user_id` | bigint unsigned | FK users; user yang membuat/memutuskan |
| `pelanggan_id` | bigint unsigned | FK pelanggan; wajib |
| `id_pelanggan` | varchar(100) | Snapshot ID eksternal |
| `no_ba` | varchar(60) | Nomor BA/order |
| `kegiatan_id` | int unsigned | FK master jenis kegiatan |
| `jenis_kegiatan` | varchar(255) | Snapshot nama jenis |
| `tanggal_kegiatan` | datetime | Tanggal pelaporan |
| `pergantian_modem` | tinyint | 1 jika ada penggantian modem/GSM |

Kolom kondisi dan alat:

`koordinat`, `kondisi_box`, `kondisi_meter`, `shuntrip`, `pembatas`, `merek_pembatas`, `arus_pembatas`, `ratio_ct`, `cosphi`, `data_sesudah`, `data_box`, `nomor_box`, `nomor_urut`, `segel_lama`, `segel_baru`, `kondisi_sr`, `pemakaian`, `kode_box`, `nomor_map`, `input_tegangan`.

Kolom pengukuran:

`arus_r/s/t`, `tegangan_r/s/t`, `wbp`, `lwbp1`, `lwbp2`, `total`, `kvarh`, `error_kwh`, `error_ct_r/s/t`.

Kolom catatan:

`pintu_luar_atas`, `pintu_luar_bawah`, `terminal_kwh`, `modem`, `peruntukan`, `kesimpulan`.

Kolom snapshot pelanggan (diisi saat laporan):

`telepon_pelanggan`, `nama`, `alamat`, `nomor_meter`, `merk_meter`, `type_meter`, `gsm`, `provider`, `nomor_modem`, `merk_modem`, `type_modem`, `tarif_daya`, `daya`.

Kolom foto:

`foto_kwh`, `foto_mcb`, `foto_box_app`, `foto_modem`, `foto_ba`, `foto_bangunan`, `foto_1`, `foto_2`, `foto_3`, `foto_4` — path relatif.

Kolom penggantian modem/GSM:

`nomor_modem_baru`, `merk_modem_baru`, `type_modem_baru`, `gsm_baru`, `provider_baru`, `petugas` (snapshot nama petugas).

Kolom audit: `created_at`, `updated_at`, `deleted_at`.

Index: `(instansi_id, tanggal_kegiatan)`, `(instansi_id, pelanggan_id)`, `(instansi_id, kegiatan_id)`, `(instansi_id, petugas_id)`, `(instansi_id, jenis_kegiatan)`, `(no_ba)`, `(created_at)`, `(deleted_at)`.

## 5. Metadata form

### `data_types`

Definisi modul form. `slug` adalah kunci stabil (`data_kegiatan`, `data_pelanggan`, ...). `name` adalah identifier internal; `display_name_*` untuk tampilan.

### `data_rows`

Definisi field per `data_type_id`. Kolom penting:

- `field` — nama kolom (atau field logika) yang dipakai controller.
- `type` — `text`, `textarea`, `number`, `select`, `checkbox`, `datetime`, `date`, `upload`, `gps`, `hidden`, `readonly`.
- `required` — validasi wajib.
- `browse`, `read`, `edit`, `add`, `delete` — flag tampilan/izin per fase.
- `details` — JSON: `options`, `source`, `suggestions`, `show_when`, `min/max/step`, `accept/max_size`, `placeholder`, `hint`.
- `order`, `group`, `width`, `placeholder` — tata letak.

Seed `data_kegiatan` memuat 76 field; `data_pelanggan` 23; `data_kegiatan_jenis` 6. Beberapa field `hidden`/`readonly` hanya untuk integrasi.

## 6. Audit, API, dan operasional

- `settings`: key unik; `value` teks; `type` string/number/boolean/path/json.
- `schema_version`: versi skema yang terpasang.
- `file_attachments`: katalog file; `entity_type` + `entity_id` + `field_name`; `stored_path` relatif. Untuk kegiatan, path mengikuti konvensi `uploads/kegiatan/kegiatan_<entity_id>_<timestamp>_<random>.<ext>`; soft delete tidak menghapus file agar riwayat foto tetap dapat diakses.
- `audit_logs`: `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, IP, user agent.
- `api_tokens`: `token_hash` SHA-256, `refresh_token_hash`, `scopes`, `expires_at`, `revoked_at`.
- `api_rate_limits`: jendela per token.
- `login_attempts`: setiap percobaan login dicatat (`identifier` email yang telah dinormalkan, `ip_address`, `success`); pembatasan login menghitung `success = 0` dalam 15 menit untuk identifier atau IP (5 kali).
- `audit_logs`: operasi penting; batch 2 menulis `login`, `logout`, `instansi.select`; batch 3 menambah `pelanggan.*` dan master-data; batch 4 menambah `kegiatan.create/update/delete`; batch 5 menulis `pelanggan.create/update/delete/import` dari API. `old_values`/`new_values` berupa JSON, tidak boleh memuat kata sandi atau token plaintext.

## 7. Aturan kualitas data

- `id_pelanggan` unik per instansi; kosong diperbolehkan untuk pelanggan baru, tetapi formulir menyarankan mengisinya.
- `nomor_meter` tidak unik; mungkin duplikat karena data lapangan; validasi visual di aplikasi.
- `no_ba` tidak unik; mungkin banyak catatan untuk satu order.
- String `"null"` dari export lama tidak disimpan sebagai literal; dikonversi ke NULL/empty saat import.
- Angka tidak disimpan dengan separator ribuan; input dibersihkan.
- `daya` menyimpan satuan jika ada (`16500 VA`) agar tidak kehilangan informasi; kolom `daya` tidak dipakai untuk aritmetika.
- `tarif_daya` tetap teks; `tarif` master hanya dropdown.

## 8. Migrasi legacy

Lihat [`legacy-consolidation.md`](legacy-consolidation.md). Ringkasan: tabel bisnis dipindahkan; tabel infrastruktur Laravel (`jobs`, `migrations`, `oauth_*`, `menu_items`, `menus`, `translations`) tidak dibawa. Peta ID dibuat per instansi; `data_kegiatans` direfleksikan ke ID baru dalam transaksi.

## 9. Backup & restore

```bash
mysqldump --single-transaction --routines --triggers amr_lisna > backup.sql
# restore
mysql amr_lisna < backup.sql
```

File upload tidak termasuk dump SQL; backup terpisah via `rsync`/`tar` pada direktori `public/uploads`.
