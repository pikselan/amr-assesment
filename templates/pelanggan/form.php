<?php
declare(strict_types=1);
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $instansiOptions */
$isEdit = isset($pelanggan);
$action = $isEdit ? '/pelanggan/' . (int) ($pelanggan['id'] ?? 0) . '/edit' : '/pelanggan';
$submitLabel = $isEdit ? 'Simpan perubahan' : 'Tambah pelanggan';
?>
<section class="page-header">
    <div>
        <p class="eyebrow"><?= $isEdit ? 'Edit data' : 'Data baru' ?></p>
        <h1><?= $isEdit ? 'Ubah Pelanggan' : 'Tambah Pelanggan' ?></h1>
    </div>
</section>
<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="instansi_id" value="<?= e((string) ($form['instansi_id'] ?? '')) ?>">
    <div class="form-grid">
        <div class="form-group">
            <label for="id_pelanggan">ID Pelanggan</label>
            <input class="form-control" id="id_pelanggan" name="id_pelanggan" value="<?= e((string) ($form['id_pelanggan'] ?? '')) ?>" placeholder="Contoh: 546401377028">
            <span class="field-help">Opsional; bila kosong akan dihasilkan saat impor.</span>
        </div>
        <div class="form-group">
            <label for="nama">Nama Pelanggan</label>
            <input class="form-control" id="nama" name="nama" value="<?= e((string) ($form['nama'] ?? '')) ?>" required>
        </div>
        <div class="form-group">
            <label for="telepon">Telepon</label>
            <input class="form-control" id="telepon" name="telepon" value="<?= e((string) ($form['telepon'] ?? '')) ?>" placeholder="08xxxxxxxxxx">
        </div>
        <div class="form-group">
            <label for="tarif_daya">Tarif / Daya</label>
            <select class="form-control" id="tarif_daya" name="tarif_daya">
                <option value="">— pilih tarif —</option>
                <?php foreach (['B1','B2','B3','I1','I2','I3','P1','P2','P3','S1','S2K','L'] as $tarif): ?>
                    <option value="<?= e($tarif) ?>" <?= ($form['tarif_daya'] ?? '') === $tarif ? 'selected' : '' ?>><?= e($tarif) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="daya">Daya</label>
            <input class="form-control" id="daya" name="daya" value="<?= e((string) ($form['daya'] ?? '')) ?>" placeholder="16500 VA">
        </div>
        <div class="form-group">
            <label for="nomor_meter">Nomor Meter</label>
            <input class="form-control" id="nomor_meter" name="nomor_meter" value="<?= e((string) ($form['nomor_meter'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="merk_meter">Merk Meter</label>
            <input class="form-control" id="merk_meter" name="merk_meter" value="<?= e((string) ($form['merk_meter'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="type_meter">Tipe Meter</label>
            <input class="form-control" id="type_meter" name="type_meter" value="<?= e((string) ($form['type_meter'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="nomor_modem">Nomor Modem</label>
            <input class="form-control" id="nomor_modem" name="nomor_modem" value="<?= e((string) ($form['nomor_modem'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="merk_modem">Merk Modem</label>
            <input class="form-control" id="merk_modem" name="merk_modem" value="<?= e((string) ($form['merk_modem'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="type_modem">Tipe Modem</label>
            <input class="form-control" id="type_modem" name="type_modem" value="<?= e((string) ($form['type_modem'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="provider">Provider GSM</label>
            <input class="form-control" id="provider" name="provider" value="<?= e((string) ($form['provider'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="gsm">Nomor GSM</label>
            <input class="form-control" id="gsm" name="gsm" value="<?= e((string) ($form['gsm'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="nomor_box">Nomor Box</label>
            <input class="form-control" id="nomor_box" name="nomor_box" value="<?= e((string) ($form['nomor_box'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="nomor_urut">Nomor Urut</label>
            <input class="form-control" id="nomor_urut" name="nomor_urut" value="<?= e((string) ($form['nomor_urut'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="kode_box">Kode Box</label>
            <input class="form-control" id="kode_box" name="kode_box" value="<?= e((string) ($form['kode_box'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="nomor_map">Nomor Map</label>
            <input class="form-control" id="nomor_map" name="nomor_map" value="<?= e((string) ($form['nomor_map'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="berkas">Berkas</label>
            <input class="form-control" id="berkas" name="berkas" value="<?= e((string) ($form['berkas'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select class="form-control" id="status" name="status">
                <option value="aktif" <?= ($form['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= ($form['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <?php if (!empty($canChooseInstansi) && count($instansiOptions) > 1): ?>
        <div class="form-group full">
            <label for="instansi_id">Instansi</label>
            <select class="form-control" id="instansi_id" name="instansi_id">
                <?php foreach ($instansiOptions as $option): ?>
                    <option value="<?= (int) $option['id'] ?>" <?= (string) ($form['instansi_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e((string) $option['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
        <a class="btn btn-secondary" href="/pelanggan">Batal</a>
    </div>
</form>
