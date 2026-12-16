<?php
declare(strict_types=1);
/** @var array<string,mixed> $filters */
/** @var \App\Lib\Pagination $pagination */
/** @var array<int,array<string,mixed>> $rows */
$baseQuery = http_build_query(array_filter([
    'search' => $filters['search'] ?? '',
    'status' => $filters['status'] ?? '',
    'tarif' => $filters['tarif'] ?? '',
]));
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Data master</p>
        <h1>Pelanggan</h1>
        <p class="muted"><?= e($instansi['nama'] ?? 'Tidak ada instansi') ?><?php if ($instansi !== null): ?> · <?= e($instansi['kode'] ?? '') ?><?php endif; ?></p>
    </div>
    <div class="toolbar">
        <?php if ($canImport): ?><a class="btn btn-secondary" href="/pelanggan/import">Impor CSV</a><?php endif; ?>
        <?php if ($canExport): ?><a class="btn btn-secondary" href="/pelanggan/export">Ekspor CSV</a><?php endif; ?>
        <?php if ($canCreate): ?><a class="btn btn-primary" href="/pelanggan/baru">Tambah Pelanggan</a><?php endif; ?>
    </div>
</section>

<form method="get" action="/pelanggan" class="card" style="padding:1rem; margin-bottom:1.5rem;">
    <div class="form-grid">
        <div class="form-group">
            <label for="search">Cari</label>
            <input class="form-control" id="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Nama, ID pelanggan, nomor meter...">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select class="form-control" id="status" name="status">
                <option value="">Semua</option>
                <option value="aktif" <?= ($filters['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= ($filters['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="form-group">
            <label for="tarif">Tarif</label>
            <input class="form-control" id="tarif" name="tarif" value="<?= e($filters['tarif'] ?? '') ?>" placeholder="B2, I2, R3...">
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-secondary" href="/pelanggan">Reset</a>
        </div>
    </div>
</form>

<?php if ($rows === []): ?>
<div class="empty-state">
    <p>Tidak ada pelanggan pada filter ini.</p>
    <?php if ($canCreate): ?><a class="btn btn-primary" href="/pelanggan/baru">Tambah pelanggan</a><?php endif; ?>
</div>
<?php else: ?>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>ID Pel</th>
                <th>Nama</th>
                <th>Alamat</th>
                <th>Telepon</th>
                <th>Tarif</th>
                <th>Daya</th>
                <th>Nomor Meter</th>
                <th>Modem</th>
                <th>Box</th>
                <th>Status</th>
                <th class="nowrap">Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="nowrap"><?= e((string) ($row['id_pelanggan'] ?? '')) ?></td>
                <td><?= e((string) ($row['nama'] ?? '')) ?></td>
                <td><?= e((string) ($row['alamat'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['telepon'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['tarif_daya'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['daya'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['nomor_meter'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['nomor_modem'] ?? '')) ?></td>
                <td class="nowrap"><?= e((string) ($row['kode_box'] ?? '')) ?></td>
                <td class="nowrap"><span class="badge <?= e(($row['status'] ?? '') === 'aktif' ? 'badge-success' : 'badge-neutral') ?>"><?= e((string) ($row['status'] ?? '')) ?></span></td>
                <td class="nowrap">
                    <div class="actions">
                        <a class="btn btn-secondary btn-sm" href="/pelanggan/<?= (int) $row['id'] ?>">Detail</a>
                        <?php if ($canUpdate ?? false): ?><a class="btn btn-secondary btn-sm" href="/pelanggan/<?= (int) $row['id'] ?>/edit">Ubah</a><?php endif; ?>
                        <?php if ($canDelete ?? false): ?><form method="post" action="/pelanggan/<?= (int) $row['id'] ?>/hapus" style="display:inline" onsubmit="return confirm('Soft delete pelanggan ini?')"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form><?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?= $pagination->links($baseQuery) ?>
