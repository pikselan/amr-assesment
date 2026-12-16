<?php
declare(strict_types=1);
/** @var array<string,mixed> $form */
/** @var array<int,array<string,mixed>> $roles */
$isEdit = isset($user);
$action = $isEdit ? '/user/' . (int) ($user['id'] ?? 0) . '/edit' : '/user/baru';
$currentRole = (string) ($form['role_id'] ?? '');
$passwordHint = $isEdit ? 'Kosongkan untuk mempertahankan kata sandi saat ini.' : 'Minimal 8 karakter.';
?>
<section class="page-header"><div><p class="eyebrow"><?= $isEdit ? 'Edit akun' : 'Akun baru' ?></p><h1><?= $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h1></div></section>
<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="instansi_id" value="<?= e((string) ($form['instansi_id'] ?? '')) ?>">
    <div class="form-grid">
        <div class="form-group"><label for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= e((string) ($form['name'] ?? '')) ?>" required></div>
        <div class="form-group"><label for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="<?= e((string) ($form['email'] ?? '')) ?>" required></div>
        <div class="form-group"><label for="role_id">Role</label><select class="form-control" id="role_id" name="role_id">
            <?php foreach ($roles as $role): ?>
                <option value="<?= (int) $role['id'] ?>" <?= $currentRole === (string) $role['id'] ? 'selected' : '' ?>><?= e((string) $role['display_name']) ?> (<?= e((string) $role['name']) ?>)</option>
            <?php endforeach; ?>
        </select></div>
        <div class="form-group"><label for="status">Status</label><select class="form-control" id="status" name="status"><option value="aktif" <?= ($form['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= ($form['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="form-group"><label for="avatar">Avatar (path relatif)</label><input class="form-control" id="avatar" name="avatar" value="<?= e((string) ($form['avatar'] ?? '')) ?>" placeholder="users/default.png"></div>
        <div class="form-group"><label for="password">Kata Sandi</label><input class="form-control" id="password" name="password" type="password" minlength="8" placeholder="••••••••"><span class="field-help"><?= e($passwordHint) ?></span></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan' : 'Tambah' ?></button><a class="btn btn-secondary" href="/user">Batal</a></div>
</form>
