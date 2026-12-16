# Pemetaan Field Form Kegiatan

Dokumen ini memetakan label yang terlihat pada screenshot `UI mobile apps.jpg` ke nama kolom database/API. Label dibaca dengan OCR (RapidOCR) dan ditegaskan dengan struktur tabel di dump referensi (`data_kegiatans`, `pelanggans`). Karena OCR pada gambar mobile dapat kebingungan antar-label pendek, setiap baris diberi tingkat keyakinan:

- **Tinggi** — label jelas dan ada padanan kolom di dump/export.
- **Sedang** — label jelas tetapi catatan penamaan belum final (misal varian "foto modem").
- **Pendugaan** — label OCR ambigu; gunakan sebagai nama interim dan *jangan* menganggapnya field final tanpa konfirmasi visual.

Form dibagi menjadi bagian sesuai urutan tampilan di screenshot: header/identifikasi, pelanggan, box, kegiatan, pergantian modem, kondisi, pengukuran tegangan, pengukuran arus, stand KWH, error, catatan/segel, dan upload foto.

## 1. Header dan identifikasi

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Pilih Jenis Kegiatan` | dropdown | `kegiatan_id` (+ `jenis_kegiatan` snapshot) | Tinggi | Master `kegiatans`; seed 11 jenis. |
| `No BA` | text | `no_ba` | Tinggi | Di CSV bisa berisi koordinat; pisahkan ke `koordinat` saat import. |
| `Lokasi GPS` | input teks/GPS | `koordinat` | Tinggi | Format `latitude,longitude`; umumnya `-6.233418,106.522042`. |
| `Tanggal` | date | `tanggal_kegiatan` | Tinggi | Default hari ini; disimpan datetime. |
| `Petugas` | dropdown | `petugas_id` / `petugas` | Tinggi | Petugas dipilih dari role petugas/staff instansi yang sama. |

## 2. Data pelanggan

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Pelanggan` (pemilih) | search/dropdown | `pelanggan_id` | Tinggi | Wajib; bisa memilih "pelanggan baru". |
| `Nama` | text | `pelanggan_id` → snapshot `nama` | Tinggi | Snapshot nama pada `data_kegiatans` agar laporan tetap tampil jika pelanggan diubah. |
| `Alamat` | textarea | `alamat` | Tinggi | Dipisahkan sesuai alur export. |
| `Tarif/Daya` | text | `tarif_daya`, `daya` | Tinggi | `tarif_daya` dropdown master; `daya` tetap string. |
| `No Meter` | text | `nomor_meter` | Tinggi | Teks; tidak ubah ke angka. |
| `Merk Meter` | text | `merk_meter` | Tinggi | Contoh: WASION. |
| `Tipe Meter` | text | `type_meter` | Tinggi | Contoh: AMETER300. |
| `No Modem` | text | `nomor_modem` | Tinggi | Teks; angka panjang. |
| `Merk Modem` | text | `merk_modem` | Tinggi | Contoh: SANXING. |
| `Tipe Modem` | text | `type_modem` | Tinggi | Contoh: CSI21P. |
| `Provider` | text/dropdown | `provider` | Tinggi | Contoh: XL. |
| `No GSM` | text | `gsm` | Tinggi | Teks; mungkin dipakai juga untuk penggantian. |

## 3. Data box

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Kode Box` | text | `kode_box` | Tinggi (label; OCR sebelumnya "Kotie Bax") | Ekspor lama berisi literal `null`; importer harus memetakan ke NULL/empty. |
| `Nomor Map` | text | `nomor_map` | Tinggi (label; OCR sebelumnya "Nornor Mag") | Sama; literal `null` tidak disimpan. |
| `No Box` | text | `nomor_box` | Tinggi | Ada di tabel, namun belum terlihat jelas di OCR. |
| `No Urut` | text | `nomor_urut` | Tinggi | Digunakan untuk urutan/posisi box. |
| `Kondisi Box` | select | `kondisi_box` | Tinggi | Nilai populer: `Baik`, `Rusak`, `Kosong`, `Kirim` (baru), dll. |

## 4. Pergantian modem (conditional)

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Jika Pergantian Modem *` | checkbox | `pergantian_modem` | Tinggi | Wajib wajib (wajib jika true); mengatur tampilan sub-form. |
| `Merk Modem Baru` | text | `merk_modem_baru` | Tinggi | Hanya aktif saat pergantian. |
| `Tipe Modem Baru` | text | `type_modem_baru` | Tinggi | Hanya aktif saat pergantian. |
| `Provider` (bagian ini) | text/dropdown | `provider_baru` | Tinggi | Memakai label yang sama dengan pelanggan; konteksnya pergantian. |
| `Nomor GSM Baru` | text | `gsm_baru` | Tinggi | Nomor GSM baru; tidak menyentuh `gsm` pelanggan. |
| `Nomor Modem Baru` | text | `nomor_modem_baru` | Tinggi | Nomor modem baru. |
| `Segel Lama` | upload/text | `segel_lama` | Tinggi | Dilengkapi `foto_modem`? Lihat catatan foto. |
| `Segel Baru` | upload/text | `segel_baru` | Tinggi | Simpan sebagai file, bukan teks. |

## 5. Kondisi

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Kondisi Meter` | select | `kondisi_meter` | Tinggi | Nilai: `Baik`, `Terbakar`, `Tidak ada`, `Kosong`. |
| `Kondisi SR` | select | `kondisi_sr` | Tinggi | Nilai: `Transparan`, `Dalam Bangunan`, `Kotak`, `Lainnya`. |
| `Shuntrip` | select | `shuntrip` | Tinggi | Nilai: `Tidak Terpasang`, `Terpasang`. |
| `Pembatas` | select | `pembatas` | Tinggi | Nilai: `MCB`, `MCCB`, `NH Fuse`. |
| `Merk Pembatas` | text | `merek_pembatas` | Tinggi | Dump awal memakai `merk_pembatas`; kolom canonical adalah `merek_pembatas`. |
| `Arus Pembatas` | number | `arus_pembatas` | Tinggi | Nominal, contoh 10/16/25/35/50/63/100/300 A. |
| `Pemakaian` | select | `pemakaian` | Tinggi | Nilai populer `isi`; berisi teks deskriptif jika mengisi. |
| `Ratio CT` | text | `ratio_ct` | Tinggi | Nilai: `1`, `1x`, `300/5A`, `200/5A`. |
| `Cosphi` | number | `cosphi` | Tinggi | 0–1; umumnya 0.91–1 bila diisi. |

## 6. Pengukuran tegangan

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Tegangan R/S/T` | number | `tegangan_r`, `tegangan_s`, `tegangan_t` | Tinggi | Kolom R/S/T terpisah; angka desimal allowed. |
| `Input Tegangan` | text | `input_tegangan` | Tinggi | Di CSV umumnya kosong; pertahankan sebagai catatan. |

## 7. Pengukuran arus

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Arus R/S/T` | number | `arus_r`, `arus_s`, `arus_t` | Tinggi | Nilai 0–100 A; desimal. |

## 8. Stand KWH meter

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Stand KWH Meter` | number | `wbp`, `lwbp1`, `lwbp2`, `total` | Sedang | Sub-label OCR `W`, `L Watt`, `kWh?` tidak pasti. Tiga nilai dipakai sebagai pengukuran awal/setelah; mapping ke `wbp/lwbp1/lwbp2` bersifat pendugaan hingga konfirmasi. |
| `Total` | number | `total` | Tinggi | Total kWh pada saat pemeriksaan. |

## 9. Pengukuran error

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Error CT R/S/T` | number | `error_ct_r`, `error_ct_s`, `error_ct_t` | Tinggi | Mencapai kolom yang awalnya hilang; ditambahkan ke skema. |
| `Error kWh` | number | `error_kwh` | Tinggi | Ditambahkan ke skema agar sesuai screenshot. |

## 10. Nomor segel dan catatan

| Label OCR | Jenis | Kolom/API | Keyakinan | Catatan |
|---|---|---|---|---|
| `Nomor Segel` | text | belum ada kolom persisten | Sedang | Tidak terlihat sebagai kolom pada tabel dump; rencana menyimpannya dalam catatan atau kolom baru setelah konfirmasi. Tidak dipetakan ke kolom yang ada agar tidak kehilangan nilai. |
| `Pintu Luar Atas` | select/text | `pintu_luar_atas` | Tinggi | Nilai: `Tetap`, `Buka`. |
| `Pintu Luar Bawah` | select/text | `pintu_luar_bawah` | Tinggi | Nilai: `Tetap`, `Buka`. |
| `Terminal kWh` | select/text | `terminal_kwh` | Tinggi | Nilai: `Tetap`, `Buka`. |
| `Modem` | select/text | `modem` | Tinggi | Catatan/status modem (tidak sama `nomor_modem`). |
| `Peruntukan` | select/text | `peruntukan` | Tinggi | Nilai: `Gudang`, `Tower BTS`, `PJU`, `Ruko`, pabrik, dll. |
| `Kesimpulan` | textarea | `kesimpulan` | Tinggi | Contoh: restart modem via GSM, perawatan koordinat, TO. |

## 11. Upload foto

| Label OCR | Field/API | Keyakinan | Catatan |
|---|---|---|---|
| `Foto KWH` | `foto_kwh` | Tinggi | Kolom persisten; nama file di-generate server. |
| `Foto MCB` | `foto_mcb` | Tinggi | Sama. |
| `Foto Box` | `foto_box_app` | Tinggi | Label OCR awal "Box/App"; dipetakan ke `foto_box_app`. |
| `Foto BA` | `foto_ba` | Tinggi | Sama. |
| `Foto Bangunan` | `foto_bangunan` | Tinggi | Sama. |
| `Foto Modem` (pertama) | `foto_modem` | Sedang | Label jelas, namun ada label kedua dengan penamaan mirip. |
| `Foto Modem` (kedua, y≈6756 px) | `foto_modem` atau `foto_modem_lama` | Pendugaan | Duplikat label pada OCR; kemungkinan foto modem/adaptor lama. Tidak dipetakan ke kolom baru sebelum konfirmasi. |
| `Foto Error CT` | belum ada kolom persisten | Pendugaan | Tidak ada kolom di dump; rencana menyimpan di slot foto tambahan (`foto_1`..`foto_4`) atau kolom baru setelah konfirmasi. |
| `Foto Sesudah` | slot foto tambahan | Sedang | OCR `FstinIT`; kemungkinan "Foto Sesudah". Slot tetap provisional (`foto_1`..`foto_4`), bukan penamaan final. |
| `Foto Fasor` | slot foto tambahan atau kolom baru | Pendugaan | Label tergores; kemungkinan "Fasor" (komponen) atau "Faktor". Jangan memakai sebagai nama final sebelum dicek. |

Catatan: nama file upload mengikuti konvensi `kegiatan/{id_pelanggan}/...` atau `kegiatan/{no_ba}/...`; format dipertahankan dari dump (`foto_kwh`, `foto_mcb`, ...). Simpan path relatif ke `public/`.

## 12. Catatan OCR dan kolom yang tidak pasti

| Label OCR | Interpretasi | Status |
|---|---|---|
| `Kotie Bax` | `Kode Box` | Label disamakan; kolom `kode_box` sudah ada. |
| `Nornor Mag` | `Nomor Map` | Label disamakan; kolom `nomor_map` sudah ada. |
| `FstinIT` | `Foto Sesudah` (pendugaan) | Tidak digunakan sebagai nama kolom. |
| `Foto Fasor` | `Foto Fasor` / `Faktor` (pendugaan) | Ambigu; belum dipetakan ke slot tertentu. |
| `Foto Modem` (kedua) | `Foto Modem Lama` (pendugaan) | Tidak dipetakan ke kolom baru; tetap `foto_modem` untuk yang pertama. |
| `Stand KWH Meter` sub-label | `W`, `L Watt`, `kWh?` | Tiga sub-label sulit dibaca; mapping ke `wbp/lwbp1/lwbp2` bersifat sementara. |
| `Nomor Segel` | catatan lapangan | Tidak ada kolom persisten; cek apakah perlu menambah kolom baru. |

## 13. Field yang tidak ditemukan di screenshot

Beberapa kolom yang ada di dump tidak terlihat jelas pada OCR mobile (misal `kondisi_sr` detail, `nomor_urut`, `nomor_box`). Karena tidak ingin mengarang isi, kolom tersebut tetap tersedia di model tetapi belum diberi label final. Sebaiknya dilengkapi dengan verifikasi visual atau rincian layar lain.

## 14. Validasi yang disarankan

- `pelanggan_id`, `jenis_kegiatan`, `tanggal_kegiatan` wajib.
- `no_ba` opsional; format tidak dipaksa agar kompatibel dengan catatan lapangan.
- `cosphi` 0–1; `arus_*` dan `tegangan_*` non-negatif.
- Koordinat parsable; range -90..90 dan -180..180.
- Foto: JPG/PNG/WEBP, ≤10 MB, maksimum 10 foto per kegiatan.
- `pergantian_modem` wajib konsisten: jika true, minimal satu dari `nomor_modem_baru`/`gsm_baru` diisi.
