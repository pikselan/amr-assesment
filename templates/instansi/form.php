<?php
declare(strict_types=1);
/** @var array<string,mixed> $form */
$isEdit = isset($instansi);
$action = $isEdit ? '/master/instansi/' . (int) ($instansi['id'] ?? 0) . '/edit' : '/master/instansi/baru';
?>
<section class="page-header">
    <div><p class="eyebrow"><?= $isEdit ? 'Edit data' : 'Data baru' ?></p><h1><?= $isEdit ? 'Ubah Instansi' : 'Tambah Instansi' ?></h1></div>
</section>
<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="form-group"><label for="kode">Kode Instansi</label><input class="form-control" id="kode" name="kode" value="<?= e((string) ($form['kode'] ?? '')) ?>" required><span class="field-help">Unik; dipakai pada label/API.</span></div>
        <div class="form-group"><label for="nama">Nama Instansi</label><input class="form-control" id="nama" name="nama" value="<?= e((string) ($form['nama'] ?? '')) ?>" required></div>
        <div class="form-group"><label for="telepon">Telepon</label><input class="form-control" id="telepon" name="telepon" value="<?= e((string) ($form['telepon'] ?? '')) ?>"></div>
        <div class="form-group"><label for="email">Email</label><input class="form-control" id="email" name="email" value="<?= e((string) ($form['email'] ?? '')) ?>" placeholder="admin@instansi.example"></div>
        <div class="form-group"><label for="logo_path">Path Logo</label><input class="form-control" id="logo_path" name="logo_path" value="<?= e((string) ($form['logo_path'] ?? '')) ?>" placeholder="assets/img/logo-instansi.png"><span class="field-help">Relatif ke public/.</span></div>
        <div class="form-group"><label for="status">Status</label><select class="form-control" id="status" name="status"><option value="aktif" <?= ($form['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= ($form['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="form-group"><label for="urutan">Urutan</label><input class="form-control" id="urutan" name="urutan" type="number" min="0" value="<?= e((string) ($form['urutan'] ?? 0)) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan' : 'Tambah' ?></button><a class="btn btn-secondary" href="/master/instansi">Batal</a></div>
</form>
