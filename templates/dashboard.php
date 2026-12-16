<?php
declare(strict_types=1);
/** @var array<string,mixed> $user */
/** @var array<string,mixed>|null $instansi */
/** @var array<string,mixed>|null $subsistem */
/** @var array{pelanggan:int,kegiatan:int,bulan_ini:int} $kpi */
/** @var array<int,array<string,mixed>> $perJenis */
/** @var array<int,array<string,mixed>> $perPetugas */
/** @var array<string,array<int,string>> $akses */
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1>Selamat datang, <?= e($user['name'] ?? 'Pengguna') ?></h1>
        <p class="muted">
            <?= e($instansi['nama'] ?? 'Tidak ada instansi') ?>
            <?php if ($subsistem !== null): ?>
                · <?= e($subsistem['nama']) ?>
            <?php endif; ?>
            · Role <?= e((string) ($user['role_name'] ?? '')) ?>
        </p>
    </div>
    <div class="toolbar">
        <a class="btn btn-secondary" href="/instansi">Ubah instansi</a>
    </div>
</section>

<div class="kpi-grid">
    <div class="kpi">
        <p class="label">Pelanggan</p>
        <p class="value"><?= format_number($kpi['pelanggan']) ?></p>
        <p class="meta">aktif di instansi ini</p>
    </div>
    <div class="kpi">
        <p class="label">Laporan kegiatan</p>
        <p class="value"><?= format_number($kpi['kegiatan']) ?></p>
        <p class="meta">total periode</p>
    </div>
    <div class="kpi">
        <p class="label">Bulan ini</p>
        <p class="value"><?= format_number($kpi['bulan_ini']) ?></p>
        <p class="meta">laporan masuk</p>
    </div>
    <div class="kpi">
        <p class="label">Koneksi</p>
        <p class="value kpi-text"><?= e(APP_ENV === 'production' ? 'Produksi' : 'Development') ?></p>
        <p class="meta">PHP native · satu database</p>
    </div>
</div>

<?php if ($perJenis !== []): ?>
<section class="section-block">
    <h2>Ringkasan per jenis kegiatan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Jenis kegiatan</th><th class="numeric">Jumlah</th></tr></thead>
            <tbody>
            <?php foreach ($perJenis as $row): ?>
                <tr><td><?= e((string) ($row['label'] ?? '')) ?></td><td class="numeric"><?= format_number($row['jumlah']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($perPetugas !== []): ?>
<section class="section-block">
    <h2>Ringkasan per petugas</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Petugas</th><th class="numeric">Jumlah laporan</th></tr></thead>
            <tbody>
            <?php foreach ($perPetugas as $row): ?>
                <tr><td><?= e((string) ($row['label'] ?? '')) ?></td><td class="numeric"><?= format_number($row['jumlah']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="section-block">
    <h2>Akses Anda</h2>
    <p class="muted small">Berikut grup permission yang aktif untuk role dan instansi yang dipilih. UI hanya menampilkan menu yang benar-benar diizinkan.</p>
    <?php if ($akses === []): ?>
        <p class="muted">Belum ada permission yang diberikan.</p>
    <?php else: ?>
        <ul class="help-list">
            <?php foreach ($akses as $group => $actions): ?>
                <li><strong><?= e($group) ?></strong> — <?= e(implode(', ', array_map(static fn (string $a): string => ucfirst(str_replace('_', ' ', $a)), $actions))) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
