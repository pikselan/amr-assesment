# Konsolidasi Database Legacy

Dokumen ini menjelaskan strategi memindahkan data dari empat database instansi ke satu database aplikasi. Tool eksekusi (`tools/consolidate.php`) merupakan tahap berikutnya setelah skema disetujui.

## 1. Database sumber

| Nama database | Kedalaman data | Catatan |
|---|---|---|
| `lisnateluknaga_amr` | tabel laporan AMR | Salah satu sumber ke `data_kegiatans` |
| `lisnacikupa_amr` | tabel laporan AMR | Salah satu sumber ke `data_kegiatans` |
| `lisnacikupa_assesment` | tabel asesment | Salah satu sumber ke `data_kegiatans` |
| `lisnabanterutara_amr` | tabel laporan AMR | Salah satu sumber ke `data_kegiatans` |

Dump referensi `database-2026-09-26_edited.sql` (584.982 byte, 9.455 baris, MariaDB 11.7.2) berisi DDL dan view; tidak berisi `INSERT`, sehingga dump bukan sumber data operasional. Data operasional tetap di database live masing-masing.

## 2. Prinsip pemindahan

1. **Read-only di sumber.** Tool membaca dump/database sumber; tidak mengubah skema atau data sumber.
2. **Satu database tujuan.** Semua baris masuk ke `amr_lisna` (atau nama `.env`), dengan `instansi_id` dan `subsistem_id` yang ditentukan per sumber.
3. **Master terlebih dahulu.** `instansi` → `subsistem` → `pelanggans` → `data_kegiatans` → file. Urutan ini mengikuti FK.
4. **Transaksi per batch.** Batch misal 1.000 baris; commit setelah batch sukses, rollback untuk batch yang gagal.
5. **Idempoten.** Sebelum insert, cek `(instansi_id, id_pelanggan, tanggal_kegiatan, no_ba)`; jika sudah ada, lewati atau update sesuai mode.
6. **Tidak mengubah sumber.** Jika ada tabel lokal tambahan, itu tetap di sumber dan hanya dibaca.

## 3. Peta tabel sumber → tujuan

### 3.1 Tabel laporan utama

| Sumber | Tujuan | Catatan |
|---|---|---|
| `data_kegiatans` | `data_kegiatans` | Peta kolom 1:1 untuk kolom yang sama; field baru dapat NULL. |
| `pelanggans` | `pelanggans` | `id_pelanggan` dipetakan; jika kosong, hasilkan `P-<instansi>-<rowid>`. |
| `kegiatans` | `kegiatans` | Normalisasi nama; case-insensitive; jenis duplikat digabung. |
| `instansi`/`subsistem` (jika ada) | `instansi`/`subsistem` | Jika tidak ada, buat baris dari konfigurasi pemindahan. |
| `users` | `users` | Hanya akun aktif yang relevan; password tidak dipindahkan (buat ulang). |

### 3.2 Tabel pendukung

| Sumber | Tujuan | Catatan |
|---|---|---|
| `tarif` | `tarif` | Jika tabel tidak ada, buat dari daftar tarif di konfigurasi. |
| `settings` | `settings` | Pindah key global; nilai per instansi dipetakan ke `instansi.*`. |
| `file_attachments` / path | `file_attachments` | Pindah file fisik ke `public/uploads/`; path relatif disimpan. |
| `data_kegiatans_before` | arsip | Opsional; jangan pindah ke tabel aktif. |

### 3.3 Tabel yang tidak dipindahkan

`jobs`, `failed_jobs`, `migrations`, `oauth_*`, `password_resets`, `menu_items`, `menus`, `translations`, `sessions`, `cache`, `api_tokens` (framework). Tabel tersebut infrastruktur framework, bukan data bisnis.

## 4. Pemetaan kolom

### 4.1 Kolom yang identik

`id_pelanggan`, `nama`, `alamat`, `tarif_daya`, `daya`, `nomor_meter`, `merk_meter`, `type_meter`, `nomor_modem`, `merk_modem`, `type_modem`, `provider`, `gsm`, `berkas`, `nomor_box`, `nomor_urut`, `kode_box`, `nomor_map`.

### 4.2 Kolom yang namanya berbeda

| Sumber | Target | Catatan |
|---|---|---|
| `jenis_kegiatan` | `kegiatan_id` + `jenis_kegiatan` | Ambil ID dari master; nama disimpan sebagai snapshot. |
| `tanggal` | `tanggal_kegiatan` | Konversi ke datetime. |
| `petugas` | `petugas_id` + `petugas` | Petugas bisa NULL; nama disimpan sebagai snapshot. |
| `foto_*` | `foto_*` | Path relatif disimpan; file dipindahkan. |
| `koordinat` | `koordinat` | Jika hanya ada di `no_ba`, pecah. |
| `kondisi_*` | kolom yang sama | Normalisasi nilai; nilai baru tetap disimpan. |

### 4.3 Kolom yang hilang/ditambahkan

- `error_kwh`, `error_ct_r/s/t`: ditambahkan ke skema agar sesuai screenshot.
- `pergantian_modem`: ditambahkan.
- `merek_pembatas`: penamaan canonical; sumber `merk_pembatas` dipetakan.
- `nomor_modem_baru`, `merk_modem_baru`, `type_modem_baru`, `provider_baru`, `gsm_baru`: dari sub-form pergantian.
- `subsistem_id`: diisi dari pemetaan instansi.

## 5. Pemetaan ID dan unique

- `pelanggans.id_pelanggan` unik per `instansi_id`.
- `data_kegiatans` tidak memiliki unique constraint; deduplikasi manual berdasarkan `(instansi_id, id_pelanggan, tanggal_kegiatan, no_ba)`.
- `data_kegiatans.petugas_id` nullable agar historis tidak rusak jika akun dihapus.

## 6. File upload

1. Baca daftar file dari kolom `foto_*` (path relatif atau absolute).
2. Salin ke `public/uploads/kegiatan/<instansi>/<tahun>/`.
3. Perbarui path di tabel tujuan.
4. File yang tidak ditemukan dicatat; jangan menghapus sumber.

## 7. Verifikasi

Setelah migrasi:

- Jumlah baris `data_kegiatans` tujuan = jumlah sumber (kecuali duplikat).
- Jumlah `pelanggans` tujuan ≥ jumlah pelanggan unik sumber.
- Tidak ada `pelanggan_id` orfan di `data_kegiatans`.
- Semua file path ada fisik.
- Sample 10 laporan dibandingkan secara manual.

## 8. Rollback

Tool harus menyediakan `--dry-run` dan laporan per batch. Untuk rollback, karena migrasi bersifat append, opsi aman adalah soft delete batch (`migrated_batch_id`) atau pemulihan dari backup, bukan menghapus seluruh tabel.

## 9. Langkah berikutnya

1. Inventarisasi tabel dan kolom tiap database sumber.
2. Penyusunan file konfigurasi pemetaan (`config/consolidation.php`).
3. Implementasi `tools/consolidate.php` dengan mode `--dry-run`.
4. Uji pada salinan database staging.
5. Eksekusi produksi dengan jendela maintenance.

> Catatan: dump referensi hanya berisi DDL, sehingga data persen tervalidasi melalui query ke database live atau melalui CSV export yang tersedia.
