<?php
declare(strict_types=1);
/** @var array<int,array<string,mixed>> $rows */
$baseQuery = http_build_query(array_filter(['role' => $filters['role'] ?? '', 'search' => $filters['search'] ?? '']));
?>
<section class="page-header">
    <div><p class="eyebrow">Akun</p><h1>Pengguna</h1><p class="muted">Status nonaktif tetap menyimpan data; login tidak lagi diperbolehkan.</p></div>
    <?php if ($canCreate): ?><div class="toolbar"><a class="btn btn-primary" href="/user/baru">Tambah Pengguna</a></div><?php endif; ?>
</section>
<form method="get" action="/user" class="card" style="padding:1rem; margin-bottom:1.5rem;">
    <div class="form-grid">
        <div class="form-group"><label for="search">Cari</label><input class="form-control" id="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Nama atau email"></div>
        <div class="form-group"><label for="role">Role</label><select class="form-control" id="role" name="role"><option value="">Semua</option><?php foreach ($roles as $role): ?><option value="<?= e((string) $role['name']) ?>" <?= ($filters['role'] ?? '') === $role['name'] ? 'selected' : '' ?>><?= e((string) $role['display_name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-secondary" href="/user">Reset</a></div>
    </div>
</form>
<?php if ($rows === []): ?><div class="empty-state"><p>Tidak ada user pada filter ini.</p></div><?php else: ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Instansi</th><th>Status</th><th>Login terakhir</th><th class="nowrap">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e((string) $row['name']) ?></td>
                <td><?= e((string) $row['email']) ?></td>
                <td><span class="badge badge-neutral"><?= e((string) ($row['role_display'] ?? $row['role_name'] ?? '')) ?></span></td>
                <td><?= e((string) ($row['instansi_nama'] ?? '')) ?></td>
                <td><span class="badge <?= $row['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>"><?= e((string) $row['status']) ?></span></td>
                <td class="nowrap"><?= e((string) ($row['last_login_at'] ?? '—')) ?></td>
                <td class="nowrap">
                    <a class="btn btn-secondary btn-sm" href="/user/<?= (int) $row['id'] ?>/edit">Ubah</a>
                    <?php if ($canDelete ?? false): ?><form method="post" action="/user/<?= (int) $row['id'] ?>/nonaktif" style="display:inline" onsubmit="return confirm('Nonaktifkan user ini?')"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button></form><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?= $pagination->links($baseQuery) ?>
