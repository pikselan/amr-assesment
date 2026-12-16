<?php
declare(strict_types=1);
/** @var array<int,array<string,mixed>> $subsistem */
?>
<section class="page-header">
    <div><p class="eyebrow">Master data</p><h1>Subsistem</h1><p class="muted">Sub-sistem operasi di dalam instansi (misal AMR dan Assesment).</p></div>
    <?php if ($canManage): ?><div class="toolbar"><a class="btn btn-primary" href="/master/subsistem/baru">Tambah Subsistem</a></div><?php endif; ?>
</section>
<?php if ($subsistem === []): ?><div class="empty-state"><p>Belum ada subsistem.</p></div><?php else: ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Instansi</th><th>Kode</th><th>Nama</th><th>Status</th><th>Urutan</th><th class="nowrap">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($subsistem as $row): ?>
            <tr>
                <td><?= e((string) ($row['instansi_nama'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) $row['kode']) ?></td>
                <td><?= e((string) $row['nama']) ?></td>
                <td><span class="badge <?= $row['status'] === 'aktif' ? 'badge-success' : 'badge-neutral' ?>"><?= e((string) $row['status']) ?></span></td>
                <td class="numeric"><?= (int) $row['urutan'] ?></td>
                <td class="nowrap">
                    <?php if ($canManage): ?>
                    <a class="btn btn-secondary btn-sm" href="/master/subsistem/<?= (int) $row['id'] ?>/edit">Ubah</a>
                    <form method="post" action="/master/subsistem/<?= (int) $row['id'] ?>/nonaktif" style="display:inline" onsubmit="return confirm('Nonaktifkan subsistem ini?')"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
