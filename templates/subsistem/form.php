<?php
declare(strict_types=1);
/** @var array<string,mixed> $form */
$isEdit = isset($subsistem);
$action = $isEdit ? '/master/subsistem/' . (int) ($subsistem['id'] ?? 0) . '/edit' : '/master/subsistem/baru';
?>
<section class="page-header"><div><p class="eyebrow"><?= $isEdit ? 'Edit data' : 'Data baru' ?></p><h1><?= $isEdit ? 'Ubah Subsistem' : 'Tambah Subsistem' ?></h1></div></section>
<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="form-group"><label for="instansi_id">Instansi</label><select class="form-control" id="instansi_id" name="instansi_id">
            <?php foreach (Database::fetchAll('SELECT id, nama FROM instansi WHERE status = \'aktif\' ORDER BY urutan, nama') as $option): ?>
                <option value="<?= (int) $option['id'] ?>" <?= (string) ($form['instansi_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e((string) $option['nama']) ?></option>
            <?php endforeach; ?>
        </select></div>
        <div class="form-group"><label for="kode">Kode Subsistem</label><input class="form-control" id="kode" name="kode" value="<?= e((string) ($form['kode'] ?? '')) ?>" required></div>
        <div class="form-group"><label for="nama">Nama Subsistem</label><input class="form-control" id="nama" name="nama" value="<?= e((string) ($form['nama'] ?? '')) ?>" required></div>
        <div class="form-group"><label for="deskripsi">Deskripsi</label><textarea class="form-control" id="deskripsi" name="deskripsi"><?= e((string) ($form['deskripsi'] ?? '')) ?></textarea></div>
        <div class="form-group"><label for="status">Status</label><select class="form-control" id="status" name="status"><option value="aktif" <?= ($form['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= ($form['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="form-group"><label for="urutan">Urutan</label><input class="form-control" id="urutan" name="urutan" type="number" min="0" value="<?= e((string) ($form['urutan'] ?? 0)) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan' : 'Tambah' ?></button><a class="btn btn-secondary" href="/master/subsistem">Batal</a></div>
</form>
