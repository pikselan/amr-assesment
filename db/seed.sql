-- ============================================================
--  Seed master data untuk database AMR dan Assesment Lisna.
--  Jalankan setelah db/schema.sql.
--  Catatan: instansi di bawah adalah placeholder berasal dari
--  nama database legacy; sesuaikan nama/kontak di halaman Master.
-- ============================================================


-- ------------------------------------------------------------
-- ROLE (4 role)
-- ------------------------------------------------------------

INSERT INTO `roles` (`id`,`name`,`display_name`) VALUES
  (1, 'superadmin', 'Super Admin'),
  (2, 'admin',      'Admin Instansi'),
  (3, 'staff',      'Staff Instansi'),
  (4, 'petugas',    'Petugas Lapangan');


-- ------------------------------------------------------------
-- PERMISSION (kunci granular; role menerima lewat permission_role)
-- ------------------------------------------------------------

INSERT INTO `permissions` (`key`,`table_name`,`description`) VALUES
  ('dashboard.view', NULL, 'Melihat dashboard ringkasan'),
  ('pelanggan.view', 'pelanggans', 'Melihat data pelanggan'),
  ('pelanggan.create', 'pelanggans', 'Menambah data pelanggan'),
  ('pelanggan.update', 'pelanggans', 'Mengubah data pelanggan'),
  ('pelanggan.delete', 'pelanggans', 'Menghapus data pelanggan'),
  ('pelanggan.import', 'pelanggans', 'Mengimpor data pelanggan dari CSV'),
  ('pelanggan.export', 'pelanggans', 'Mengekspor data pelanggan'),
  ('kegiatan.view', 'data_kegiatans', 'Melihat data kegiatan'),
  ('kegiatan.create', 'data_kegiatans', 'Mencatat data kegiatan'),
  ('kegiatan.update', 'data_kegiatans', 'Mengubah data kegiatan'),
  ('kegiatan.delete', 'data_kegiatans', 'Menghapus data kegiatan'),
  ('kegiatan.export', 'data_kegiatans', 'Mengekspor data kegiatan'),
  ('instansi.view', 'instansi', 'Melihat daftar instansi'),
  ('instansi.create', 'instansi', 'Menambah instansi'),
  ('instansi.update', 'instansi', 'Mengubah instansi'),
  ('instansi.delete', 'instansi', 'Menghapus instansi'),
  ('subsistem.view', 'subsistem', 'Melihat daftar subsistem'),
  ('subsistem.create', 'subsistem', 'Menambah subsistem'),
  ('subsistem.update', 'subsistem', 'Mengubah subsistem'),
  ('subsistem.delete', 'subsistem', 'Menghapus subsistem'),
  ('kegiatan_jenis.view', 'kegiatans', 'Melihat daftar jenis kegiatan'),
  ('kegiatan_jenis.create', 'kegiatans', 'Menambah jenis kegiatan'),
  ('kegiatan_jenis.update', 'kegiatans', 'Mengubah jenis kegiatan'),
  ('kegiatan_jenis.delete', 'kegiatans', 'Menghapus jenis kegiatan'),
  ('user.view', 'users', 'Melihat daftar user'),
  ('user.create', 'users', 'Menambah user'),
  ('user.update', 'users', 'Mengubah user'),
  ('user.delete', 'users', 'Menghapus user'),
  ('audit.view', 'audit_logs', 'Melihat log audit'),
  ('reports.view', NULL, 'Melihat laporan ringkasan'),
  ('api.token.list', 'api_tokens', 'Melihat daftar token API'),
  ('api.token.revoke', 'api_tokens', 'Mencabut token API'),
  ('system.settings.view', 'settings', 'Melihat pengaturan sistem'),
  ('system.settings.update', 'settings', 'Mengubah pengaturan sistem');


-- ------------------------------------------------------------
-- GRANT PERMISSION PER ROLE
-- Superadmin: seluruh permission
-- ------------------------------------------------------------

INSERT INTO `permission_role` (`permission_id`,`role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p` CROSS JOIN `roles` `r`
WHERE `r`.`name` = 'superadmin';


-- Admin instansi: manajemen instansi sendiri + data + user instansi.
INSERT INTO `permission_role` (`permission_id`,`role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p` CROSS JOIN `roles` `r`
WHERE `r`.`name` = 'admin'
  AND `p`.`key` IN (
    'dashboard.view',
    'pelanggan.view','pelanggan.create','pelanggan.update','pelanggan.delete','pelanggan.import','pelanggan.export',
    'kegiatan.view','kegiatan.create','kegiatan.update','kegiatan.delete','kegiatan.export',
    'instansi.view','subsistem.view','kegiatan_jenis.view',
    'user.view','user.create','user.update','user.delete',
    'audit.view','reports.view',
    'api.token.list','api.token.revoke'
  );


-- Staff instansi: pelanggan + kegiatan + user petugas sendiri.
INSERT INTO `permission_role` (`permission_id`,`role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p` CROSS JOIN `roles` `r`
WHERE `r`.`name` = 'staff'
  AND `p`.`key` IN (
    'dashboard.view',
    'pelanggan.view','pelanggan.create','pelanggan.update','pelanggan.import','pelanggan.export',
    'kegiatan.view','kegiatan.create','kegiatan.update','kegiatan.export',
    'subsistem.view','kegiatan_jenis.view',
    'user.view','user.create',
    'reports.view',
    'api.token.list','api.token.revoke'
  );


-- Petugas lapangan: hanya catat/ubah/ekspor kegiatan.
INSERT INTO `permission_role` (`permission_id`,`role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p` CROSS JOIN `roles` `r`
WHERE `r`.`name` = 'petugas'
  AND `p`.`key` IN (
    'dashboard.view',
    'pelanggan.view',
    'kegiatan.view','kegiatan.create','kegiatan.update','kegiatan.export',
    'kegiatan_jenis.view',
    'reports.view',
    'api.token.list','api.token.revoke'
  );


-- ------------------------------------------------------------
-- INSTANSI (placeholder; sesuaikan di Master)
-- Kode bersifat unik dan digunakan pada URL/API.
-- ------------------------------------------------------------

INSERT INTO `instansi` (`id`,`kode`,`nama`,`alamat`,`telepon`,`email`,`logo_path`,`status`,`urutan`) VALUES
  (1, 'LISNATELUKNAGA', 'Lisna Teluknaga', NULL, NULL, NULL, NULL, 'aktif', 1),
  (2, 'LISNACIKUPA',    'Lisna Cikupa',    NULL, NULL, NULL, NULL, 'aktif', 2),
  (3, 'LISNABANTERUTARA','Lisna Banten Utara', NULL, NULL, NULL, NULL, 'aktif', 3);


-- ------------------------------------------------------------
-- SUBSISTEM (dropdown pilihan saat login)
-- ------------------------------------------------------------

INSERT INTO `subsistem` (`id`,`instansi_id`,`kode`,`nama`,`deskripsi`,`status`,`urutan`) VALUES
  (1, 1, 'TELUKNAGA-AMR', 'AMR - Teluknaga',
   'Pelaporan lapangan AMR Lisna Teluknaga', 'aktif', 1),
  (2, 2, 'CIKUPA-AMR', 'AMR - Cikupa',
   'Pelaporan lapangan AMR Lisna Cikupa', 'aktif', 1),
  (3, 2, 'CIKUPA-ASSESSMENT', 'Assesment - Cikupa',
   'Asesment operasional Lisna Cikupa', 'aktif', 2),
  (4, 3, 'BANTER-AMR', 'AMR - Banten Utara',
   'Pelaporan lapangan AMR Lisna Banten Utara', 'aktif', 1);


-- ------------------------------------------------------------
-- TARIF (dropdown; kolom tarif_daya tetap bertipe teks agar kompatibel)
-- ------------------------------------------------------------

INSERT INTO `tarif` (`kode`,`nama`,`urutan`,`is_active`) VALUES
  ('B1', 'B1', 1, 1),
  ('B2', 'B2', 2, 1),
  ('B3', 'B3', 3, 1),
  ('I1', 'I1', 4, 1),
  ('I2', 'I2', 5, 1),
  ('I3', 'I3', 6, 1),
  ('P1', 'P1', 7, 1),
  ('P2', 'P2', 8, 1),
  ('P3', 'P3', 9, 1),
  ('S1', 'S1', 10, 1),
  ('S2K','S2K',11, 1),
  ('L',  'L',  12, 1);


-- ------------------------------------------------------------
-- JENIS KEGIATAN (dinormalisasi dari data export)
-- Superadmin dapat menambah/ubah melalui Master.
-- ------------------------------------------------------------

INSERT INTO `kegiatans` (`jenis`,`kategori`,`urutan`,`is_active`) VALUES
  ('PERBAIKAN / PEMELIHARAAN KOMUNIKASI AMR', 'perbaikan', 1, 1),
  ('Restart Modem', 'perbaikan', 2, 1),
  ('Ganti Modem', 'perbaikan', 3, 1),
  ('Ganti Adaptor', 'perbaikan', 4, 1),
  ('Ganti Kabel Data', 'perbaikan', 5, 1),
  ('Ganti Antena', 'perbaikan', 6, 1),
  ('Ganti GSM', 'perbaikan', 7, 1),
  ('PASANG MODEM KE AMR', 'pemasangan', 8, 1),
  ('Pasang Modem', 'pemasangan', 9, 1),
  ('Pasang Adaptor Modem', 'pemasangan', 10, 1),
  ('Pemeriksaan', 'pemeriksaan', 11, 1);


-- ------------------------------------------------------------
-- SETTING SISTEM
-- value boolean ditulis '1'/'0'; type boolean.
-- ------------------------------------------------------------

INSERT INTO `settings` (`key`,`display_name`,`value`,`details`,`type`,`order`,`group`) VALUES
  ('app.name', 'Nama Aplikasi', 'AMR dan Assesment Lisna', NULL, 'string', 1, 'Aplikasi'),
  ('app.short_name', 'Nama Singkat', 'AMR Lisna', NULL, 'string', 2, 'Aplikasi'),
  ('app.logo', 'Logo Aplikasi', 'assets/img/logo.png', NULL, 'path', 3, 'Aplikasi'),
  ('app.favicon', 'Favicon', 'assets/img/logo.png', NULL, 'path', 4, 'Aplikasi'),
  ('app.timezone', 'Zona Waktu', 'Asia/Jakarta', NULL, 'string', 5, 'Aplikasi'),
  ('app.locale', 'Locale', 'id_ID', NULL, 'string', 6, 'Aplikasi'),
  ('app.date_format', 'Format Tanggal', 'Y-m-d', NULL, 'string', 7, 'Aplikasi'),
  ('app.datetime_format', 'Format Tanggal & Waktu', 'Y-m-d H:i:s', NULL, 'string', 8, 'Aplikasi'),

  ('upload.directory', 'Direktori Upload (relative ke public/)', 'uploads', NULL, 'path', 1, 'Upload'),
  ('upload.max_size', 'Ukuran maksimum per file', '10MB', NULL, 'string', 2, 'Upload'),
  ('upload.max_bytes', 'Ukuran maksimum per file (byte)', '10485760', NULL, 'number', 3, 'Upload'),
  ('upload.allowed_types', 'Format yang diizinkan', 'jpg,jpeg,png,webp', NULL, 'string', 4, 'Upload'),
  ('upload.max_files_per_activity', 'Maksimum foto per kegiatan', '10', NULL, 'number', 5, 'Upload'),
  ('upload.strip_exif', 'Hapus EXIF dari foto upload (1=ya)', '0', NULL, 'boolean', 6, 'Upload'),

  ('csv.delimiter', 'Pembatas CSV default', ';', NULL, 'string', 1, 'CSV'),
  ('csv.encoding', 'Encoding output CSV', 'UTF-8 BOM', NULL, 'string', 2, 'CSV'),
  ('csv.auto_detect', 'Deteksi pembatas otomatis (1=ya)', '1', NULL, 'boolean', 3, 'CSV'),
  ('activity.export_format', 'Format ekspor kegiatan', 'legacy', NULL, 'string', 4, 'CSV'),
  ('pagination.default', 'Baris per halaman default', '25', NULL, 'number', 1, 'Umum'),

  ('security.session_lifetime', 'Durasi sesi web (menit)', '120', NULL, 'number', 1, 'Keamanan'),
  ('security.lockout_attempts', 'Batas percobaan login sebelum lock', '5', NULL, 'number', 2, 'Keamanan'),
  ('security.lockout_minutes', 'Durasi lock (menit)', '15', NULL, 'number', 3, 'Keamanan'),

  ('api.access_token_ttl', 'Masa berlaku access token (jam)', '24', NULL, 'number', 1, 'API'),
  ('api.refresh_token_ttl', 'Masa berlaku refresh token (hari)', '30', NULL, 'number', 2, 'API'),
  ('api.rate_limit_per_minute', 'Batas request per menit per token', '120', NULL, 'number', 3, 'API'),
  ('api.max_page_size', 'Maksimum page size API', '100', NULL, 'number', 4, 'API'),

  ('feature.api', 'Aktifkan API v1 (1=ya)', '1', NULL, 'boolean', 1, 'Fitur'),
  ('feature.web_fallback', 'Aktifkan fallback web form (1=ya)', '1', NULL, 'boolean', 2, 'Fitur'),
  ('feature.gps', 'Aktifkan tombol GPS browser (1=ya)', '1', NULL, 'boolean', 3, 'Fitur');
