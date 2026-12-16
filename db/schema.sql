-- ============================================================
--  AMR dan Assesment Lisna
--  Skema database tunggal (MySQL 8 / MariaDB 10.6+)
--  Conventions:
--   * Semua tabel menggunakan InnoDB + utf8mb4_unicode_ci.
--   * Soft delete: kolom deleted_at (NULL = aktif).
--   * Waktu disimpan sebagai DATETIME; timezone aplikasi Asia/Jakarta.
--   * Kolom yang memiliki kata "baru" adalah snapshot pada kegiatan
--     (penggantian modem/GSM), bukan kolom master pelanggan.
--   * Path file disimpan relatif terhadap public/ (contoh:
--     uploads/kegiatan/...), sehingga aman untuk dipindah host.
-- ============================================================


-- ------------------------------------------------------------
-- 1. MASTER INSTANSI & SUBSISTEM
-- ------------------------------------------------------------

CREATE TABLE `instansi` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(40) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `instansi_kode_unique` (`kode`),
  KEY `instansi_status_index` (`status`),
  KEY `instansi_urutan_index` (`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- `created_by` sengaja tidak membuat FK ke users: instansi dibuat sebelum
-- users (users sendiri mengacu instansi), sehingga FK berdua akan saling
-- bergantung dan tidak bisa dibuat sekaligus oleh MySQL/MariaDB.

CREATE TABLE `subsistem` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `instansi_id` bigint(20) unsigned NOT NULL,
  `kode` varchar(50) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subsistem_kode_unique` (`kode`),
  KEY `subsistem_instansi_id_index` (`instansi_id`),
  KEY `subsistem_status_index` (`status`),
  CONSTRAINT `fk_subsistem_instansi` FOREIGN KEY (`instansi_id`) REFERENCES `instansi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 2. ROLE & USER
-- ------------------------------------------------------------

CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `instansi_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `avatar` varchar(255) DEFAULT 'users/default.png',
  `email_verified_at` datetime DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `settings` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_instansi_id_index` (`instansi_id`),
  KEY `users_status_index` (`status`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_instansi` FOREIGN KEY (`instansi_id`) REFERENCES `instansi` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relasi role tambahan (misal superadmin juga memegang role admin).
-- Role utama tetap di users.role_id; tabel ini untuk peran tambahan.
CREATE TABLE `user_roles` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `user_roles_user_id_index` (`user_id`),
  KEY `user_roles_role_id_index` (`role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(150) NOT NULL,
  `table_name` varchar(150) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_key_unique` (`key`),
  KEY `permissions_table_name_index` (`table_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permission_role` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `permission_role_role_id_index` (`role_id`),
  CONSTRAINT `fk_permission_role_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_permission_role_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 3. MASTER TARIF & JENIS KEGIATAN
-- ------------------------------------------------------------

CREATE TABLE `tarif` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tarif_kode_unique` (`kode`),
  KEY `tarif_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kegiatans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `jenis` varchar(255) NOT NULL,
  `kategori` enum('perbaikan','pemasangan','pemeriksaan','lainnya') NOT NULL DEFAULT 'perbaikan',
  `urutan` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kegiatans_jenis_unique` (`jenis`),
  KEY `kegiatans_kategori_index` (`kategori`),
  KEY `kegiatans_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ketersediaan jenis kegiatan per instansi (optional).
-- Baris yang tidak ada dianggap tersedia untuk semua instansi.
CREATE TABLE `kegiatan_instansi` (
  `instansi_id` bigint(20) unsigned NOT NULL,
  `kegiatan_id` int(10) unsigned NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`instansi_id`,`kegiatan_id`),
  KEY `kegiatan_instansi_kegiatan_id_index` (`kegiatan_id`),
  CONSTRAINT `fk_kegiatan_instansi_instansi` FOREIGN KEY (`instansi_id`) REFERENCES `instansi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_kegiatan_instansi_kegiatan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 4. PELANGGAN
-- ------------------------------------------------------------

CREATE TABLE `pelanggans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `instansi_id` bigint(20) unsigned NOT NULL,
  `id_pelanggan` varchar(100) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(40) DEFAULT NULL,
  `tarif_daya` varchar(30) DEFAULT NULL,
  `daya` varchar(30) DEFAULT NULL,
  `nomor_meter` varchar(60) DEFAULT NULL,
  `merk_meter` varchar(80) DEFAULT NULL,
  `type_meter` varchar(80) DEFAULT NULL,
  `nomor_modem` varchar(60) DEFAULT NULL,
  `merk_modem` varchar(80) DEFAULT NULL,
  `type_modem` varchar(80) DEFAULT NULL,
  `gsm` varchar(40) DEFAULT NULL,
  `provider` varchar(40) DEFAULT NULL,
  `berkas` varchar(500) DEFAULT NULL,
  `nomor_box` varchar(60) DEFAULT NULL,
  `nomor_urut` varchar(60) DEFAULT NULL,
  `kode_box` varchar(60) DEFAULT NULL,
  `nomor_map` varchar(60) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pelanggans_instansi_id_id_pelanggan_unique` (`instansi_id`,`id_pelanggan`),
  KEY `pelanggans_instansi_id_index` (`instansi_id`),
  KEY `pelanggans_nomor_meter_index` (`nomor_meter`),
  KEY `pelanggans_nama_index` (`nama`),
  KEY `pelanggans_status_index` (`status`),
  KEY `pelanggans_deleted_at_index` (`deleted_at`),
  CONSTRAINT `fk_pelanggans_instansi` FOREIGN KEY (`instansi_id`) REFERENCES `instansi` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pelanggans_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pelanggans_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 5. DATA KEGIATAN (LAPORAN LAPANGAN)
-- ------------------------------------------------------------

CREATE TABLE `data_kegiatans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `instansi_id` bigint(20) unsigned NOT NULL,
  `subsistem_id` bigint(20) unsigned DEFAULT NULL,
  `petugas_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `pelanggan_id` bigint(20) unsigned NOT NULL,
  `id_pelanggan` varchar(100) DEFAULT NULL,
  `no_ba` varchar(60) DEFAULT NULL,
  `kegiatan_id` int(10) unsigned NOT NULL,
  `jenis_kegiatan` varchar(255) DEFAULT NULL,
  `tanggal_kegiatan` datetime DEFAULT NULL,
  `data_sesudah` varchar(255) DEFAULT NULL,
  `koordinat` text DEFAULT NULL,
  `kondisi_box` varchar(255) DEFAULT NULL,
  `kondisi_meter` varchar(255) DEFAULT NULL,
  `shuntrip` varchar(255) DEFAULT NULL,
  `pembatas` varchar(255) DEFAULT NULL,
  `merek_pembatas` varchar(255) DEFAULT NULL,
  `arus_pembatas` float DEFAULT NULL,
  `ratio_ct` varchar(255) DEFAULT NULL,
  `cosphi` varchar(255) DEFAULT NULL,
  `arus_r` float DEFAULT NULL,
  `arus_s` float DEFAULT NULL,
  `arus_t` float DEFAULT NULL,
  `tegangan_r` float DEFAULT NULL,
  `tegangan_s` float DEFAULT NULL,
  `tegangan_t` float DEFAULT NULL,
  `wbp` float DEFAULT NULL,
  `lwbp1` float DEFAULT NULL,
  `lwbp2` float DEFAULT NULL,
  `total` float DEFAULT NULL,
  `kvarh` float DEFAULT NULL,
  `error_kwh` float DEFAULT NULL,
  `error_ct_r` float DEFAULT NULL,
  `error_ct_s` float DEFAULT NULL,
  `error_ct_t` float DEFAULT NULL,
  `pintu_luar_atas` varchar(255) DEFAULT NULL,
  `pintu_luar_bawah` varchar(255) DEFAULT NULL,
  `terminal_kwh` varchar(255) DEFAULT NULL,
  `modem` varchar(255) DEFAULT NULL,
  `peruntukan` text DEFAULT NULL,
  `kesimpulan` text DEFAULT NULL,
  `foto_kwh` varchar(500) DEFAULT NULL,
  `foto_mcb` varchar(500) DEFAULT NULL,
  `foto_box_app` varchar(500) DEFAULT NULL,
  `foto_modem` varchar(500) DEFAULT NULL,
  `foto_ba` varchar(500) DEFAULT NULL,
  `foto_bangunan` varchar(500) DEFAULT NULL,
  `foto_1` varchar(500) DEFAULT NULL,
  `foto_2` varchar(500) DEFAULT NULL,
  `foto_3` varchar(500) DEFAULT NULL,
  `foto_4` varchar(500) DEFAULT NULL,
  `nomor_modem_baru` varchar(60) DEFAULT NULL,
  `merk_modem_baru` varchar(80) DEFAULT NULL,
  `type_modem_baru` varchar(80) DEFAULT NULL,
  `gsm_baru` varchar(40) DEFAULT NULL,
  `provider_baru` varchar(40) DEFAULT NULL,
  `telepon_pelanggan` varchar(40) DEFAULT NULL,
  `nama` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nomor_meter` varchar(60) DEFAULT NULL,
  `merk_meter` varchar(80) DEFAULT NULL,
  `type_meter` varchar(80) DEFAULT NULL,
  `gsm` varchar(40) DEFAULT NULL,
  `provider` varchar(40) DEFAULT NULL,
  `nomor_modem` varchar(60) DEFAULT NULL,
  `merk_modem` varchar(80) DEFAULT NULL,
  `type_modem` varchar(80) DEFAULT NULL,
  `tarif_daya` varchar(30) DEFAULT NULL,
  `daya` varchar(30) DEFAULT NULL,
  `data_box` varchar(255) DEFAULT NULL,
  `nomor_box` varchar(60) DEFAULT NULL,
  `nomor_urut` varchar(60) DEFAULT NULL,
  `segel_lama` varchar(100) DEFAULT NULL,
  `segel_baru` varchar(100) DEFAULT NULL,
  `kondisi_sr` varchar(100) DEFAULT NULL,
  `pemakaian` varchar(50) DEFAULT NULL,
  `kode_box` varchar(60) DEFAULT NULL,
  `nomor_map` varchar(60) DEFAULT NULL,
  `input_tegangan` varchar(100) DEFAULT NULL,
  `petugas` varchar(255) DEFAULT NULL,
  `pergantian_modem` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `data_kegiatans_instansi_tanggal_index` (`instansi_id`,`tanggal_kegiatan`),
  KEY `data_kegiatans_instansi_pelanggan_index` (`instansi_id`,`pelanggan_id`),
  KEY `data_kegiatans_instansi_kegiatan_index` (`instansi_id`,`kegiatan_id`),
  KEY `data_kegiatans_instansi_petugas_index` (`instansi_id`,`petugas_id`),
  KEY `data_kegiatans_instansi_jenis_index` (`instansi_id`,`jenis_kegiatan`),
  KEY `data_kegiatans_no_ba_index` (`no_ba`),
  KEY `data_kegiatans_created_at_index` (`created_at`),
  KEY `data_kegiatans_deleted_at_index` (`deleted_at`),
  CONSTRAINT `fk_data_kegiatans_instansi` FOREIGN KEY (`instansi_id`) REFERENCES `instansi` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_data_kegiatans_subsistem` FOREIGN KEY (`subsistem_id`) REFERENCES `subsistem` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_data_kegiatans_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_data_kegiatans_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_data_kegiatans_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_data_kegiatans_kegiatan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 6. METADATA FORM (DIWARISKAN DARI SISTEM LAMA)
-- ------------------------------------------------------------

CREATE TABLE `data_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `display_name_singular` varchar(255) NOT NULL,
  `display_name_plural` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `generate_permissions` tinyint(1) NOT NULL DEFAULT 0,
  `server_side` tinyint(4) NOT NULL DEFAULT 0,
  `details` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `data_types_name_unique` (`name`),
  UNIQUE KEY `data_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `data_rows` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `data_type_id` int(10) unsigned NOT NULL,
  `field` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `browse` tinyint(1) NOT NULL DEFAULT 1,
  `read` tinyint(1) NOT NULL DEFAULT 1,
  `edit` tinyint(1) NOT NULL DEFAULT 1,
  `add` tinyint(1) NOT NULL DEFAULT 1,
  `delete` tinyint(1) NOT NULL DEFAULT 1,
  `details` text DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 1,
  `group` varchar(50) DEFAULT NULL,
  `width` varchar(20) NOT NULL DEFAULT 'full',
  `placeholder` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `data_rows_data_type_id_index` (`data_type_id`),
  KEY `data_rows_order_index` (`data_type_id`,`order`),
  CONSTRAINT `fk_data_rows_type` FOREIGN KEY (`data_type_id`) REFERENCES `data_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- 7. SETTING, FILE, AUDIT & API
-- ------------------------------------------------------------

CREATE TABLE `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(150) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `value` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'string',
  `order` int(11) NOT NULL DEFAULT 1,
  `group` varchar(50) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schema_version` (
  `version` varchar(20) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `file_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `field_name` varchar(50) DEFAULT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `stored_path` varchar(500) NOT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned DEFAULT NULL,
  `checksum_sha256` char(64) DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `file_attachments_entity_index` (`entity_type`,`entity_id`),
  KEY `file_attachments_uploaded_by_index` (`uploaded_by`),
  CONSTRAINT `fk_file_attachments_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `role` varchar(30) DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(512) DEFAULT NULL,
  `request_id` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_index` (`user_id`),
  KEY `audit_logs_entity_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `refresh_token_hash` char(64) DEFAULT NULL,
  `scopes` varchar(255) DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `last_used_ip` varchar(45) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `refresh_expires_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_user_id_index` (`user_id`),
  KEY `api_tokens_refresh_hash_unique` (`refresh_token_hash`),
  CONSTRAINT `fk_api_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_rate_limits` (
  `token_id` bigint(20) unsigned NOT NULL,
  `window_start` datetime NOT NULL,
  `request_count` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`token_id`,`window_start`),
  CONSTRAINT `fk_api_rate_limits_token` FOREIGN KEY (`token_id`) REFERENCES `api_tokens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(190) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `login_attempts_identifier_index` (`identifier`,`attempted_at`),
  KEY `login_attempts_ip_index` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
