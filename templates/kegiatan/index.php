<?php
declare(strict_types=1);
/** @var array<string,mixed> $filters */
/** @var \App\Lib\Pagination $pagination */
/** @var array<int,array<string,mixed>> $rows */
$baseQuery = http_build_query(array_filter([
    'search' => $filters['search'] ?? '',
    'pelanggan_id' => $filters['pelanggan_id'] ?? '',
    'jenis' => $filters['jenis'] ?? '',
    'petugas_id' => $filters['petugas_id'] ?? '',
    'from' => $filters['from'] ?? '',
    'to' => $filters['to'] ?? '',
]));
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Operasional lapangan</p>
        <h1>Kegiatan</h1>
        <p class="muted"><?= e($instansi['nama'] ?? 'Tidak ada instansi') ?><?php if ($instansi !== null): ?> · <?= e((string) ($instansi['kode'] ?? '')) ?><?php endif; ?></p>
    </div>
    <div class="toolbar">
        <?php if ($canExport): ?><a class="btn btn-secondary" href="/kegiatan/export">Ekspor CSV</a><?php endif; ?>
        <?php if ($canCreate): ?><a class="btn btn-primary" href="/kegiatan/baru">Catat Kegiatan</a><?php endif; ?>
    </div>
</section>

<form method="get" action="/kegiatan" class="card" style="padding:1rem; margin-bottom:1.5rem;">
    <div class="form-grid">
        <div class="form-group">
            <label for="search">Cari</label>
            <input class="form-control" id="search" name="search" value="<?= e((string) ($filters['search'] ?? '')) ?>" placeholder="No BA, ID pelanggan, nama...">
        </div>
        <div class="form-group">
            <label for="pelanggan_id">Pelanggan</label>
            <input class="form-control" id="pelanggan_id" name="pelanggan_id" type="number" min="1" value="<?= e((string) ($filters['pelanggan_id'] ?? '')) ?>" placeholder="ID pelanggan">
        </div>
        <div class="form-group">
            <label for="jenis">Jenis Kegiatan</label>
            <input class="form-control" id="jenis" name="jenis" value="<?= e((string) ($filters['jenis'] ?? '')) ?>" placeholder="Contoh: Restart Modem">
        </div>
        <div class="form-group">
            <label for="petugas_id">Petugas</label>
            <input class="form-control" id="petugas_id" name="petugas_id" type="number" min="1" value="<?= e((string) ($filters['petugas_id'] ?? '')) ?>" placeholder="ID petugas">
        </div>
        <div class="form-group">
            <label for="from">Dari Tanggal</label>
            <input class="form-control" id="from" name="from" type="date" value="<?= e((string) ($filters['from'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="to">Sampai Tanggal</label>
            <input class="form-control" id="to" name="to" type="date" value="<?= e((string) ($filters['to'] ?? '')) ?>">
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-secondary" href="/kegiatan">Reset</a>
        </div>
    </div>
</form>

<?php if ($rows === []): ?>
<div class="empty-state">
    <p>Tidak ada kegiatan pada filter ini.</p>
    <?php if ($canCreate): ?><a class="btn btn-primary" href="/kegiatan/baru">Catat kegiatan pertama</a><?php endif; ?>
</div>
<?php else: ?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No BA</th>
                <th>Pelanggan</th>
                <th>Jenis</th>
                <th>Petugas</th>
                <th class="nowrap">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="nowrap"><?= e(format_date($row['tanggal_kegiatan'] ?? null)) ?></td>
                <td class="nowrap"><?= e((string) ($row['no_ba'] ?? '')) ?></td>
                <td>
                    <?= e((string) ($row['pelanggan_nama'] ?? '')) ?>
                    <?php if (!empty($row['p_id_pelanggan'])): ?><br><span class="muted small"><?= e((string) $row['p_id_pelanggan']) ?></span><?php endif; ?>
                </td>
                <td><?= e((string) ($row['jenis_master'] ?? $row['jenis_kegiatan'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['petugas_nama'] ?? $row['petugas'] ?? '')) ?></td>
                <td class="nowrap">
                    <div class="actions">
                        <a class="btn btn-secondary btn-sm" href="/kegiatan/<?= (int) $row['id'] ?>">Detail</a>
                        <?php if ($canUpdate ?? false): ?><a class="btn btn-secondary btn-sm" href="/kegiatan/<?= (int) $row['id'] ?>/edit">Ubah</a><?php endif; ?>
                        <?php if ($canDelete ?? false): ?><form method="post" action="/kegiatan/<?= (int) $row['id'] ?>/hapus" class="inline-form" data-confirm="Soft delete kegiatan ini?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form><?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?= $pagination->links($baseQuery) ?>
