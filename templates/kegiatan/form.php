<?php
declare(strict_types=1);
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $customers */
/** @var array<int,array<string,mixed>> $types */
/** @var array<int,array<string,mixed>> $petugas */
$isEdit = isset($kegiatan);
$action = $isEdit ? '/kegiatan/' . (int) ($kegiatan['id'] ?? 0) . '/edit' : '/kegiatan';
$submitLabel = $isEdit ? 'Simpan perubahan' : 'Catat kegiatan';
$tanggal = is_string($form['tanggal_kegiatan'] ?? null)
    ? str_replace(' ', 'T', substr($form['tanggal_kegiatan'], 0, 16))
    : '';
?>

<section class="page-header">
    <div>
        <p class="eyebrow"><?= $isEdit ? 'Edit data' : 'Data baru' ?></p>
        <h1><?= $isEdit ? 'Ubah Kegiatan' : 'Catat Kegiatan' ?></h1>
    </div>
</section>

<form method="post" action="<?= e($action) ?>" class="card" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="instansi_id" value="<?= e((string) ($form['instansi_id'] ?? '')) ?>">

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Pelanggan &amp; kegiatan</h2>
        <div class="form-grid">
            <div class="form-group full">
                <label for="pelanggan_id">Pelanggan</label>
                <select class="form-control" id="pelanggan_id" name="pelanggan_id" required>
                    <option value="">— pilih pelanggan —</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (string) ($form['pelanggan_id'] ?? '') === (string) $customer['id'] ? 'selected' : '' ?>>
                            <?= e((string) $customer['nama']) ?><?php if (!empty($customer['nomor_meter'])): ?> · <?= e((string) $customer['nomor_meter']) ?><?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="kegiatan_id">Jenis Kegiatan</label>
                <select class="form-control" id="kegiatan_id" name="kegiatan_id">
                    <option value="">— pilih jenis —</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['id'] ?>" <?= (string) ($form['kegiatan_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>><?= e((string) $type['jenis']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="no_ba">No BA</label>
                <input class="form-control" id="no_ba" name="no_ba" value="<?= e((string) ($form['no_ba'] ?? '')) ?>" placeholder="Contoh: 11082">
            </div>
            <div class="form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan</label>
                <input class="form-control" id="tanggal_kegiatan" name="tanggal_kegiatan" type="datetime-local" value="<?= e($tanggal) ?>" required>
            </div>
            <div class="form-group">
                <label for="petugas_id">Petugas</label>
                <select class="form-control" id="petugas_id" name="petugas_id">
                    <option value="">— pilih petugas —</option>
                    <?php foreach ($petugas as $petugasRow): ?>
                        <option value="<?= (int) $petugasRow['id'] ?>" <?= (string) ($form['petugas_id'] ?? '') === (string) $petugasRow['id'] ? 'selected' : '' ?>><?= e((string) $petugasRow['name']) ?><?php if (!empty($petugasRow['email'])): ?> · <?= e((string) $petugasRow['email']) ?><?php endif; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Lokasi</h2>
        <div class="form-grid">
            <div class="form-group full">
                <label for="koordinat">Koordinat GPS</label>
                <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                    <input class="form-control" id="koordinat" name="koordinat" value="<?= e((string) ($form['koordinat'] ?? '')) ?>" placeholder="Contoh: -6.233418,106.522042">
                    <button type="button" class="btn btn-secondary btn-sm" data-gps data-gps-target="#koordinat">Ambil Lokasi</button>
                </div>
                <span class="field-help">Koordinat disimpan sebagai teks “lat,lng”. GPS opsional.</span>
            </div>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Kondisi peralatan</h2>
        <div class="form-grid">
            <div class="form-group">
                <label for="kondisi_box">Kondisi Box</label>
                <select class="form-control" id="kondisi_box" name="kondisi_box">
                    <option value="">— pilih —</option>
                    <?php foreach (['Baik','Rusak','Terbakar','Blank','Lainnya'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($form['kondisi_box'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="kondisi_meter">Kondisi Meter</label>
                <select class="form-control" id="kondisi_meter" name="kondisi_meter">
                    <option value="">— pilih —</option>
                    <?php foreach (['Baik','Rusak','Terbakar','Blank','Lainnya'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($form['kondisi_meter'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="kondisi_sr">Kondisi SR</label>
                <select class="form-control" id="kondisi_sr" name="kondisi_sr">
                    <option value="">— pilih —</option>
                    <?php foreach (['Transparan','Dalam Bangunan','Tidak Ada'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($form['kondisi_sr'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="shuntrip">Shuntrip</label>
                <select class="form-control" id="shuntrip" name="shuntrip">
                    <option value="">— pilih —</option>
                    <?php foreach (['Terpasang','Tidak Terpasang'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($form['shuntrip'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="pembatas">Pembatas</label>
                <select class="form-control" id="pembatas" name="pembatas">
                    <option value="">— pilih —</option>
                    <?php foreach (['MCB','MCCB','NH Fuse','Tidak Ada'] as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($form['pembatas'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="merek_pembatas">Merk Pembatas</label>
                <input class="form-control" id="merek_pembatas" name="merek_pembatas" value="<?= e((string) ($form['merek_pembatas'] ?? '')) ?>" placeholder="Schneider, ABB...">
            </div>
            <div class="form-group">
                <label for="arus_pembatas">Arus Pembatas (A)</label>
                <input class="form-control" id="arus_pembatas" name="arus_pembatas" type="number" step="any" min="0" value="<?= e((string) ($form['arus_pembatas'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="ratio_ct">Ratio CT</label>
                <input class="form-control" id="ratio_ct" name="ratio_ct" value="<?= e((string) ($form['ratio_ct'] ?? '')) ?>" placeholder="1x, 300/5A...">
            </div>
            <div class="form-group">
                <label for="cosphi">Cosphi</label>
                <input class="form-control" id="cosphi" name="cosphi" type="number" step="0.01" min="0" max="1" value="<?= e((string) ($form['cosphi'] ?? '')) ?>">
            </div>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Pengukuran</h2>
        <div class="form-grid">
            <div class="form-group">
                <label for="tegangan_r">Tegangan R (V)</label>
                <input class="form-control" id="tegangan_r" name="tegangan_r" type="number" step="any" min="0" value="<?= e((string) ($form['tegangan_r'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="tegangan_s">Tegangan S (V)</label>
                <input class="form-control" id="tegangan_s" name="tegangan_s" type="number" step="any" min="0" value="<?= e((string) ($form['tegangan_s'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="tegangan_t">Tegangan T (V)</label>
                <input class="form-control" id="tegangan_t" name="tegangan_t" type="number" step="any" min="0" value="<?= e((string) ($form['tegangan_t'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="arus_r">Arus R (A)</label>
                <input class="form-control" id="arus_r" name="arus_r" type="number" step="any" min="0" value="<?= e((string) ($form['arus_r'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="arus_s">Arus S (A)</label>
                <input class="form-control" id="arus_s" name="arus_s" type="number" step="any" min="0" value="<?= e((string) ($form['arus_s'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="arus_t">Arus T (A)</label>
                <input class="form-control" id="arus_t" name="arus_t" type="number" step="any" min="0" value="<?= e((string) ($form['arus_t'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="wbp">WBP</label>
                <input class="form-control" id="wbp" name="wbp" type="number" step="any" min="0" value="<?= e((string) ($form['wbp'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="lwbp1">LWBP1</label>
                <input class="form-control" id="lwbp1" name="lwbp1" type="number" step="any" min="0" value="<?= e((string) ($form['lwbp1'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="lwbp2">LWBP2</label>
                <input class="form-control" id="lwbp2" name="lwbp2" type="number" step="any" min="0" value="<?= e((string) ($form['lwbp2'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="total">Total</label>
                <input class="form-control" id="total" name="total" type="number" step="any" min="0" value="<?= e((string) ($form['total'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="kvarh">kVarh</label>
                <input class="form-control" id="kvarh" name="kvarh" type="number" step="any" min="0" value="<?= e((string) ($form['kvarh'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="error_kwh">Error KWH</label>
                <input class="form-control" id="error_kwh" name="error_kwh" type="number" step="any" min="0" value="<?= e((string) ($form['error_kwh'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="error_ct_r">Error CT R</label>
                <input class="form-control" id="error_ct_r" name="error_ct_r" type="number" step="any" min="0" value="<?= e((string) ($form['error_ct_r'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="error_ct_s">Error CT S</label>
                <input class="form-control" id="error_ct_s" name="error_ct_s" type="number" step="any" min="0" value="<?= e((string) ($form['error_ct_s'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="error_ct_t">Error CT T</label>
                <input class="form-control" id="error_ct_t" name="error_ct_t" type="number" step="any" min="0" value="<?= e((string) ($form['error_ct_t'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="input_tegangan">Input Tegangan</label>
                <input class="form-control" id="input_tegangan" name="input_tegangan" value="<?= e((string) ($form['input_tegangan'] ?? '')) ?>">
            </div>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Pergantian modem</h2>
        <div class="form-grid">
            <div class="form-group full">
                <label class="checkbox-row">
                    <input type="checkbox" name="pergantian_modem" value="1" <?= (int) ($form['pergantian_modem'] ?? 0) ? 'checked' : '' ?>>
                    <span>Pergantian modem dilakukan</span>
                </label>
            </div>
            <div class="form-group">
                <label for="nomor_modem_baru">Nomor Modem Baru</label>
                <input class="form-control" id="nomor_modem_baru" name="nomor_modem_baru" value="<?= e((string) ($form['nomor_modem_baru'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="merk_modem_baru">Merk Modem Baru</label>
                <input class="form-control" id="merk_modem_baru" name="merk_modem_baru" value="<?= e((string) ($form['merk_modem_baru'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="type_modem_baru">Tipe Modem Baru</label>
                <input class="form-control" id="type_modem_baru" name="type_modem_baru" value="<?= e((string) ($form['type_modem_baru'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="provider_baru">Provider GSM Baru</label>
                <input class="form-control" id="provider_baru" name="provider_baru" value="<?= e((string) ($form['provider_baru'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="gsm_baru">Nomor GSM Baru</label>
                <input class="form-control" id="gsm_baru" name="gsm_baru" value="<?= e((string) ($form['gsm_baru'] ?? '')) ?>">
            </div>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Foto</h2>
        <p class="muted small" style="margin-top:0;">Upload gambar JPG, PNG, atau WEBP. Foto yang baru menggantikan gambar lama pada kolom yang sama.</p>
        <div class="photo-grid">
            <?php foreach (KegiatanService::PHOTO_FIELDS as $field): ?>
                <?php
                $labels = [
                    'foto_kwh' => 'Foto KWH',
                    'foto_mcb' => 'Foto MCB',
                    'foto_box_app' => 'Foto Box (App)',
                    'foto_modem' => 'Foto Modem',
                    'foto_ba' => 'Foto BA',
                    'foto_bangunan' => 'Foto Bangunan',
                    'foto_1' => 'Foto Modem/Adaptor (lama)',
                    'foto_2' => 'Foto Error CT',
                    'foto_3' => 'Foto Sesudah',
                    'foto_4' => 'Foto Fasor (pendugaan)',
                ];
                $label = $labels[$field] ?? $field;
                $previewId = 'preview-' . $field;
                ?>
                <div class="photo-slot">
                    <div id="<?= e($previewId) ?>" style="display:flex; align-items:center; justify-content:center; min-height:80px; width:100%;">
                        <?php if (!empty($form[$field])): ?>
                            <img src="<?= e(upload_url((string) $form[$field])) ?>" alt="<?= e($label) ?>">
                        <?php else: ?>
                            <span class="muted small">Belum ada gambar.</span>
                        <?php endif; ?>
                    </div>
                    <div class="photo-label"><?= e($label) ?></div>
                    <button type="button" class="btn btn-ghost btn-sm remove-photo" data-remove-file="#<?= e($field) ?>" data-preview-target="#<?= e($previewId) ?>">Hapus</button>
                    <input class="sr-only" type="file" id="<?= e($field) ?>" name="<?= e($field) ?>" accept="image/jpeg,image/png,image/webp" data-preview="#<?= e($previewId) ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--line);">
        <h2 style="font-size:1.05rem;">Catatan</h2>
        <div class="form-grid">
            <div class="form-group">
                <label for="data_sesudah">Data Sebelumnya (opsional)</label>
                <textarea class="form-control" id="data_sesudah" name="data_sesudah"><?= e((string) ($form['data_sesudah'] ?? '')) ?></textarea>
            </div>
            <div class="form-group">
                <label for="data_box">Data Box (opsional)</label>
                <textarea class="form-control" id="data_box" name="data_box"><?= e((string) ($form['data_box'] ?? '')) ?></textarea>
            </div>
            <div class="form-group">
                <label for="peruntukan">Peruntukan</label>
                <textarea class="form-control" id="peruntukan" name="peruntukan"><?= e((string) ($form['peruntukan'] ?? '')) ?></textarea>
            </div>
            <div class="form-group">
                <label for="kesimpulan">Kesimpulan</label>
                <textarea class="form-control" id="kesimpulan" name="kesimpulan"><?= e((string) ($form['kesimpulan'] ?? '')) ?></textarea>
            </div>
            <div class="form-group">
                <label for="pintu_luar_atas">Pintu Luar Atas</label>
                <input class="form-control" id="pintu_luar_atas" name="pintu_luar_atas" value="<?= e((string) ($form['pintu_luar_atas'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="pintu_luar_bawah">Pintu Luar Bawah</label>
                <input class="form-control" id="pintu_luar_bawah" name="pintu_luar_bawah" value="<?= e((string) ($form['pintu_luar_bawah'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="terminal_kwh">Terminal kWh</label>
                <input class="form-control" id="terminal_kwh" name="terminal_kwh" value="<?= e((string) ($form['terminal_kwh'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="modem">Modem</label>
                <input class="form-control" id="modem" name="modem" value="<?= e((string) ($form['modem'] ?? '')) ?>" placeholder="Tetap / Diganti">
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
        <a class="btn btn-secondary" href="/kegiatan">Batal</a>
    </div>
</form>
