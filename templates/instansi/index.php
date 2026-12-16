<?php
declare(strict_types=1);
/** @var array<int,array<string,mixed>> $instansi */
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Master data</p>
        <h1>Instansi</h1>
        <p class="muted">Satu instansi = satu cakupan data pelanggan dan kegiatan. Nonaktifkan instansi untuk tidak memakai.</p>
    </div>
    <?php if ($canManage): ?><div class="toolbar"><a class="btn btn-primary" href="/master/instansi/baru">Tambah Instansi</a></div><?php endif; ?>
</section>
<?php if ($instansi === []): ?>
<div class="empty-state"><p>Belum ada instansi.</p><?php if ($canManage): ?><a class="btn btn-primary" href="/master/instansi/baru">Tambah instansi pertama</a><?php endif; ?></div>
<?php else: ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Kode</th><th>Nama</th><th>Status</th><th>Logo</th><th>Urutan</th><th class="nowrap">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($instansi as $row): ?>
            <tr>
                <td class="nowrap"><?= e((string) $row['kode']) ?></td>
                <td><?= e((string) $row['nama']) ?></td>
                <td><span class="badge <?= $row['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>"><?= e((string) $row['status']) ?></span></td>
                <td><?= $row['logo_path'] !== null && $row['logo_path'] !== '' ? '<img src="/' . e((string) $row['logo_path']) . '" alt="" style="width:32px;height:32px;object-fit:contain;">' : '—' ?></td>
                <td class="numeric"><?= (int) $row['urutan'] ?></td>
                <td class="nowrap">
                    <?php if ($canManage): ?>
                    <a class="btn btn-secondary btn-sm" href="/master/instansi/<?= (int) $row['id'] ?>/edit">Ubah</a>
                    <form method="post" action="/master/instansi/<?= (int) $row['id'] ?>/nonaktif" style="display:inline" onsubmit="return confirm('Nonaktifkan instansi ini? Data historis tetap dipertahankan.')"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
