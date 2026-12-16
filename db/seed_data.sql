-- ============================================================
--  Definisi field form (data_types + data_rows).
--  Jalankan setelah db/seed.sql.
--  Tipe field: text, textarea, number, select, checkbox,
--  datetime, upload, gps, hidden, readonly.
--  details JSON: options, source, suggestions, show_when,
--  min/max/step, accept/max_size, placeholder, hint.
-- ============================================================

INSERT INTO `data_types` (`id`,`name`,`slug`,`display_name_singular`,`display_name_plural`,`icon`,`description`,`generate_permissions`,`server_side`,`details`,`is_active`) VALUES
(1,'data_instansi','data_instansi','Instansi','Instansi','building','Master instansi/organisasi',0,1,NULL,1),
(2,'data_subsistem','data_subsistem','Subsistem','Subsistem','layers','Subsistem operasi per instansi',0,1,NULL,1),
(3,'data_kegiatan_jenis','data_kegiatan_jenis','Jenis Kegiatan','Jenis Kegiatan','list','Kategori pekerjaan lapangan',0,1,NULL,1),
(4,'data_pelanggan','data_pelanggan','Pelanggan','Pelanggan','users','Data pelanggan / pelanggan AMR',0,1,NULL,1),
(5,'data_kegiatan','data_kegiatan','Data Kegiatan','Data Kegiatan','clipboard','Form laporan kegiatan lapangan',0,1,NULL,1),
(6,'data_user','data_user','User','User','user','Akun pengguna',0,1,NULL,1),
(7,'data_setting','data_setting','Setting','Setting','settings','Pengaturan sistem',0,1,NULL,1);

-- ------------------------------------------------------------
-- DATA KEGIATAN (data_type_id=5)
-- ------------------------------------------------------------
INSERT INTO `data_rows` (`data_type_id`,`field`,`type`,`display_name`,`required`,`browse`,`read`,`edit`,`add`,`delete`,`details`,`order`,`group`,`width`,`placeholder`,`is_active`) VALUES
(5,'pelanggan_id','select','Pelanggan',1,1,1,1,1,1,'{"source":"pelanggans","search":["nama","id_pelanggan","nomor_meter"],"allow_new":true}',1,'data_pelanggan','full',NULL,1),
(5,'nama','text','Nama Pelanggan',0,1,1,1,1,1,NULL,2,'data_pelanggan','full','Otomatis dari data pelanggan',1),
(5,'alamat','textarea','Alamat',0,1,1,1,1,1,NULL,3,'data_pelanggan','full',NULL,1),
(5,'tarif_daya','select','Tarif',0,1,1,1,1,1,'{"source":"tarif"}',4,'data_pelanggan','half',NULL,1),
(5,'daya','text','Daya',0,1,1,1,1,1,'{"hint":"Contoh: 23000 atau 16500 VA"}',5,'data_pelanggan','half','Contoh: 23000',1),
(5,'nomor_meter','text','Nomor Meter',0,1,1,1,1,1,'{"placeholder":"Simpan sebagai teks"}',6,'data_pelanggan','half','Contoh: 215450248',1),
(5,'merk_meter','text','Merk Meter',0,1,1,1,1,1,'{"collapsible":"peralatan"}',7,'data_pelanggan','half',NULL,1),
(5,'type_meter','text','Tipe Meter',0,1,1,1,1,1,'{"collapsible":"peralatan"}',8,'data_pelanggan','half',NULL,1),
(5,'nomor_modem','text','Nomor Modem',0,1,1,1,1,1,'{"placeholder":"Simpan sebagai teks"}',9,'data_pelanggan','half',NULL,1),
(5,'merk_modem','text','Merk Modem',0,1,1,1,1,1,'{"collapsible":"peralatan"}',10,'data_pelanggan','half',NULL,1),
(5,'type_modem','text','Tipe Modem',0,1,1,1,1,1,'{"collapsible":"peralatan"}',11,'data_pelanggan','half',NULL,1),
(5,'gsm','text','Nomor GSM',0,1,1,1,1,1,NULL,12,'data_pelanggan','half',NULL,1),
(5,'provider','select','Provider GSM',0,1,1,1,1,1,'{"options":[["Telkomsel","Telkomsel"],["Indosat","Indosat"],["XL","XL"],["Axis","Axis"],["Tri","Tri"],["Smartfren","Smartfren"],["by.U","by.U"],["Lainnya","Lainnya"]]}',13,'data_pelanggan','half',NULL,1),
(5,'nomor_box','text','Nomor Box',0,1,1,1,1,1,NULL,14,'data_box','half',NULL,1),
(5,'nomor_urut','text','Nomor Urut',0,1,1,1,1,1,NULL,15,'data_box','half',NULL,1),
(5,'kode_box','text','Kode Box',0,1,1,1,1,1,NULL,16,'data_box','half',NULL,1),
(5,'nomor_map','text','Nomor Map',0,1,1,1,1,1,NULL,17,'data_box','half',NULL,1),
(5,'kegiatan_id','select','Jenis Kegiatan',1,1,1,1,1,1,'{"source":"kegiatans"}',18,'data_kegiatan','full',NULL,1),
(5,'no_ba','text','No BA',0,1,1,1,1,1,'{"placeholder":"Contoh: 11082"}',19,'data_kegiatan','half','Contoh: 11082',1),
(5,'tanggal_kegiatan','datetime','Tanggal Kegiatan',1,1,1,1,1,1,'{"type":"datetime-local"}',20,'data_kegiatan','half',NULL,1),
(5,'petugas_id','select','Petugas',0,1,1,1,1,1,'{"source":"users","roles":["petugas","staff"],"label":["name","email"],"default_current":true}',21,'data_kegiatan','half',NULL,1),
(5,'koordinat','gps','Lokasi GPS',0,1,1,1,1,1,'{"format":"lat_lng","hint":"Klik tombol GPS untuk mengambil koordinat"}',22,'data_kegiatan','full',NULL,1),
(5,'pergantian_modem','checkbox','Pergantian Modem',0,1,1,1,1,1,'{"checkbox":true}',23,'pergantian_modem','half',NULL,1),
(5,'nomor_modem_baru','text','Nomor Modem Baru',0,1,1,1,1,1,'{"show_when":{"pergantian_modem":1}}',24,'pergantian_modem','half',NULL,1),
(5,'merk_modem_baru','text','Merk Modem Baru',0,1,1,1,1,1,'{"show_when":{"pergantian_modem":1}}',25,'pergantian_modem','half',NULL,1),
(5,'type_modem_baru','text','Tipe Modem Baru',0,1,1,1,1,1,'{"show_when":{"pergantian_modem":1}}',26,'pergantian_modem','half',NULL,1),
(5,'provider_baru','select','Provider GSM Baru',0,1,1,1,1,1,'{"options":[["Telkomsel","Telkomsel"],["Indosat","Indosat"],["XL","XL"],["Axis","Axis"],["Tri","Tri"],["Smartfren","Smartfren"],["by.U","by.U"],["Lainnya","Lainnya"]],"show_when":{"pergantian_modem":1}}',27,'pergantian_modem','half',NULL,1),
(5,'gsm_baru','text','Nomor GSM Baru',0,1,1,1,1,1,'{"show_when":{"pergantian_modem":1}}',28,'pergantian_modem','half',NULL,1),
(5,'segel_lama','text','Segel Lama',0,1,1,1,1,1,'{"suggestions":["Tetap","Tidak membuka segel","Diganti"]}',29,'segel','half',NULL,1),
(5,'segel_baru','text','Segel Baru',0,1,1,1,1,1,'{"suggestions":["Tetap","Tidak membuka segel","Diganti"]}',30,'segel','half',NULL,1),
(5,'kondisi_box','select','Kondisi Box',0,1,1,1,1,1,'{"options":[["Baik","Baik"],["Rusak","Rusak"],["Terbakar","Terbakar"],["Blank","Blank"],["Lainnya","Lainnya"]]}',31,'kondisi','half',NULL,1),
(5,'kondisi_meter','select','Kondisi Meter',0,1,1,1,1,1,'{"options":[["Baik","Baik"],["Rusak","Rusak"],["Terbakar","Terbakar"],["Blank","Blank"],["Lainnya","Lainnya"]]}',32,'kondisi','half',NULL,1),
(5,'kondisi_sr','select','Kondisi SR',0,1,1,1,1,1,'{"options":[["Transparan","Transparan"],["Dalam Bangunan","Dalam Bangunan"],["Tidak Ada","Tidak Ada"]]}',33,'kondisi','half',NULL,1),
(5,'shuntrip','select','Shuntrip',0,1,1,1,1,1,'{"options":[["Terpasang","Terpasang"],["Tidak Terpasang","Tidak Terpasang"]]}',34,'kondisi','half',NULL,1),
(5,'pembatas','select','Pembatas',0,1,1,1,1,1,'{"options":[["MCB","MCB"],["MCCB","MCCB"],["NH Fuse","NH Fuse"],["Tidak Ada","Tidak Ada"]]}',35,'kondisi','half',NULL,1),
(5,'pemakaian','select','Pemakaian',0,1,1,1,1,1,'{"options":[["isi","Isi"],["kosong","Kosong"]]}',36,'kondisi','half',NULL,1),
(5,'merek_pembatas','text','Merk Pembatas',0,1,1,1,1,1,'{"suggestions":["Schneider","ABB","Hager","Multi9","HPL","Metasol","Onesto","Heivo","Lainnya"]}',37,'pembatas','half',NULL,1),
(5,'arus_pembatas','number','Arus Pembatas (A)',0,1,1,1,1,1,'{"min":0,"step":"any"}',38,'pembatas','half',NULL,1),
(5,'ratio_ct','text','Ratio CT',0,1,1,1,1,1,'{"suggestions":["1x","300/5A","200/5A","250/5A","100/5A","10x","20x","30x","40x","50x","60x"]}',39,'pembatas','half',NULL,1),
(5,'cosphi','number','Cosphi',0,1,1,1,1,1,'{"min":0,"max":1,"step":"0.01","hint":"0 sampai 1"}',40,'pembatas','half',NULL,1),
(5,'tegangan_r','number','Tegangan R (V)',0,1,1,1,1,1,'{"min":0,"step":"any"}',41,'tegangan','third',NULL,1),
(5,'tegangan_s','number','Tegangan S (V)',0,1,1,1,1,1,'{"min":0,"step":"any"}',42,'tegangan','third',NULL,1),
(5,'tegangan_t','number','Tegangan T (V)',0,1,1,1,1,1,'{"min":0,"step":"any"}',43,'tegangan','third',NULL,1),
(5,'arus_r','number','Arus R (A)',0,1,1,1,1,1,'{"min":0,"step":"any"}',44,'arus','third',NULL,1),
(5,'arus_s','number','Arus S (A)',0,1,1,1,1,1,'{"min":0,"step":"any"}',45,'arus','third',NULL,1),
(5,'arus_t','number','Arus T (A)',0,1,1,1,1,1,'{"min":0,"step":"any"}',46,'arus','third',NULL,1),
(5,'wbp','number','WBP',0,1,1,1,1,1,'{"min":0,"step":"any"}',47,'stand','third',NULL,1),
(5,'lwbp1','number','LWBP1',0,1,1,1,1,1,'{"min":0,"step":"any"}',48,'stand','third',NULL,1),
(5,'lwbp2','number','LWBP2',0,1,1,1,1,1,'{"min":0,"step":"any"}',49,'stand','third',NULL,1),
(5,'total','number','Total',0,1,1,1,1,1,'{"min":0,"step":"any"}',50,'total','half',NULL,1),
(5,'kvarh','number','kVarh',0,1,1,1,1,1,'{"min":0,"step":"any"}',51,'total','half',NULL,1),
(5,'error_kwh','number','Error KWH',0,1,1,1,1,1,'{"min":0,"step":"any"}',52,'error','half',NULL,1),
(5,'error_ct_r','number','Error CT R',0,1,1,1,1,1,'{"min":0,"step":"any"}',53,'error','third',NULL,1),
(5,'error_ct_s','number','Error CT S',0,1,1,1,1,1,'{"min":0,"step":"any"}',54,'error','third',NULL,1),
(5,'error_ct_t','number','Error CT T',0,1,1,1,1,1,'{"min":0,"step":"any"}',55,'error','third',NULL,1),
(5,'input_tegangan','text','Input Tegangan',0,1,1,1,1,1,NULL,56,'error','half',NULL,1),
(5,'pintu_luar_atas','text','Pintu Luar Atas',0,1,1,1,1,1,'{"suggestions":["Tetap","Buka","Diganti"]}',57,'segel','half',NULL,1),
(5,'pintu_luar_bawah','text','Pintu Luar Bawah',0,1,1,1,1,1,'{"suggestions":["Tetap","Buka","Diganti"]}',58,'segel','half',NULL,1),
(5,'terminal_kwh','text','Terminal kWh',0,1,1,1,1,1,'{"suggestions":["Tetap","Diganti"]}',59,'catatan','half',NULL,1),
(5,'modem','text','Modem',0,1,1,1,1,1,'{"suggestions":["Tetap","Diganti"]}',60,'catatan','half',NULL,1),
(5,'peruntukan','textarea','Peruntukan',0,1,1,1,1,1,'{"suggestions":["Gudang","Tower BTS","PJU","Ruko","Pabrik","Rumah Tinggal","Sekolah","Alfamart","Indomaret","Home industri"]}',61,'catatan','half',NULL,1),
(5,'kesimpulan','textarea','Kesimpulan',0,1,1,1,1,1,NULL,62,'catatan','half',NULL,1),
(5,'foto_kwh','upload','Foto KWH',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',63,'upload','third',NULL,1),
(5,'foto_mcb','upload','Foto MCB',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',64,'upload','third',NULL,1),
(5,'foto_box_app','upload','Foto Box (App)',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',65,'upload','third',NULL,1),
(5,'foto_ba','upload','Foto BA',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',66,'upload','third',NULL,1),
(5,'foto_bangunan','upload','Foto Bangunan',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',67,'upload','third',NULL,1),
(5,'foto_modem','upload','Foto Modem',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',68,'upload','third',NULL,1),
(5,'foto_1','upload','Foto Modem/Adaptor (lama)',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',69,'upload','third',NULL,1),
(5,'foto_2','upload','Foto Error CT',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',70,'upload','third',NULL,1),
(5,'foto_3','upload','Foto Sesudah',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',71,'upload','third',NULL,1),
(5,'foto_4','upload','Foto Fasor',0,1,1,1,1,1,'{"accept":"image/jpeg,image/png,image/webp","max_size":10485760}',72,'upload','third',NULL,1),
(5,'data_sesudah','text','Data Sebelumnya (opsional)',0,1,1,1,1,1,NULL,90,'laporan','full',NULL,1),
(5,'data_box','text','Data Box (opsional)',0,1,1,1,1,1,NULL,91,'laporan','full',NULL,1),
(5,'petugas','readonly','Petugas (snapshot)',0,1,1,0,1,1,NULL,92,'laporan','half',NULL,1),
(5,'user_id','hidden','User Aksi',0,0,0,0,0,0,NULL,93,'laporan','full',NULL,1)
;

-- ------------------------------------------------------------
-- PELANGGAN (data_type_id=4)
-- ------------------------------------------------------------
INSERT INTO `data_rows` (`data_type_id`,`field`,`type`,`display_name`,`required`,`browse`,`read`,`edit`,`add`,`delete`,`details`,`order`,`group`,`width`,`placeholder`,`is_active`) VALUES
(4,'id_pelanggan','text','ID Pelanggan',0,1,1,1,1,1,'{"placeholder":"Contoh: 546401377028"}',1,'identitas','full','Contoh: 546401377028',1),
(4,'nama','text','Nama Pelanggan',1,1,1,1,1,1,NULL,2,'identitas','full',NULL,1),
(4,'alamat','textarea','Alamat',0,1,1,1,1,1,NULL,3,'identitas','full',NULL,1),
(4,'telepon','text','Telepon Pelanggan',0,1,1,1,1,1,NULL,4,'identitas','half',NULL,1),
(4,'tarif_daya','select','Tarif',0,1,1,1,1,1,'{"source":"tarif"}',5,'identitas','half',NULL,1),
(4,'daya','text','Daya',0,1,1,1,1,1,'{"hint":"Contoh: 23000 atau 16500 VA"}',6,'identitas','half',NULL,1),
(4,'nomor_meter','text','Nomor Meter',1,1,1,1,1,1,'{"placeholder":"Simpan sebagai teks"}',7,'identitas','half','Contoh: 215450248',1),
(4,'merk_meter','text','Merk Meter',0,1,1,1,1,1,NULL,8,'peralatan','half',NULL,1),
(4,'type_meter','text','Tipe Meter',0,1,1,1,1,1,NULL,9,'peralatan','half',NULL,1),
(4,'nomor_modem','text','Nomor Modem',0,1,1,1,1,1,'{"placeholder":"Simpan sebagai teks"}',10,'peralatan','half',NULL,1),
(4,'merk_modem','text','Merk Modem',0,1,1,1,1,1,NULL,11,'peralatan','half',NULL,1),
(4,'type_modem','text','Tipe Modem',0,1,1,1,1,1,NULL,12,'peralatan','half',NULL,1),
(4,'gsm','text','Nomor GSM',0,1,1,1,1,1,NULL,13,'peralatan','half',NULL,1),
(4,'provider','select','Provider GSM',0,1,1,1,1,1,'{"options":[["Telkomsel","Telkomsel"],["Indosat","Indosat"],["XL","XL"],["Axis","Axis"],["Tri","Tri"],["Smartfren","Smartfren"],["by.U","by.U"],["Lainnya","Lainnya"]]}',14,'peralatan','half',NULL,1),
(4,'berkas','upload','Berkas',0,1,1,1,1,1,'{"accept":"application/pdf,image/jpeg,image/png","max_size":10485760}',15,'berkas','full',NULL,1),
(4,'nomor_box','text','Nomor Box',0,1,1,1,1,1,NULL,16,'box','half',NULL,1),
(4,'nomor_urut','text','Nomor Urut',0,1,1,1,1,1,NULL,17,'box','half',NULL,1),
(4,'kode_box','text','Kode Box',0,1,1,1,1,1,NULL,18,'box','half',NULL,1),
(4,'nomor_map','text','Nomor Map',0,1,1,1,1,1,NULL,19,'box','half',NULL,1),
(4,'status','select','Status',0,1,1,1,1,1,'{"options":[["aktif","Aktif"],["nonaktif","Nonaktif"]]}',20,'admin','half',NULL,1),
(4,'instansi_id','hidden','Instansi',0,0,0,0,0,0,NULL,90,'admin','full',NULL,1),
(4,'created_by','hidden','Dibuat Oleh',0,0,0,0,0,0,NULL,91,'admin','full',NULL,1),
(4,'updated_by','hidden','Diubah Oleh',0,0,0,0,0,0,NULL,92,'admin','full',NULL,1)
;

-- ------------------------------------------------------------
-- JENIS KEGIATAN (data_type_id=3)
-- ------------------------------------------------------------
INSERT INTO `data_rows` (`data_type_id`,`field`,`type`,`display_name`,`required`,`browse`,`read`,`edit`,`add`,`delete`,`details`,`order`,`group`,`width`,`placeholder`,`is_active`) VALUES
(3,'jenis','text','Jenis Kegiatan',1,1,1,1,1,1,NULL,1,'identitas','full',NULL,1),
(3,'kategori','select','Kategori',1,1,1,1,1,1,'{"options":[["perbaikan","Perbaikan"],["pemasangan","Pemasangan"],["pemeriksaan","Pemeriksaan"],["lainnya","Lainnya"]]}',2,'identitas','half',NULL,1),
(3,'urutan','number','Urutan',0,1,1,1,1,1,'{"min":0,"step":1}',3,'identitas','half',NULL,1),
(3,'is_active','checkbox','Aktif',0,1,1,1,1,1,'{"checkbox":true}',4,'identitas','half',NULL,1),
(3,'created_at','hidden','Dibuat',0,0,0,0,0,0,NULL,90,'admin','full',NULL,1),
(3,'updated_at','hidden','Diubah',0,0,0,0,0,0,NULL,91,'admin','full',NULL,1)
;
