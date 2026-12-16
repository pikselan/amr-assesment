<?php
declare(strict_types=1);
/** @var array<string,mixed> $kegiatan */
/** @var array<string,array<string,mixed>> $photos */
$jenis = (string) ($kegiatan['jenis_master'] ?? $kegiatan['jenis_kegiatan'] ?? '');
$petugas = (string) ($kegiatan['petugas'] ?? '');
?>

<section class="page-header">
    <div>
        <p class="eyebrow">Laporan lapangan</p>
        <h1><?= e((string) ($kegiatan['nama'] ?? 'Kegiatan')) ?></h1>
        <p class="muted">
            <?= e((string) ($kegiatan['no_ba'] ?? '—')) ?>
            <?php if ($jenis !== ''): ?> · <?= e($jenis) ?><?php endif; ?>
            <?php if ($petugas !== ''): ?> · <?= e($petugas) ?><?php endif; ?>
        </p>
    </div>
    <div class="toolbar">
        <a class="btn btn-secondary" href="/kegiatan">Kembali</a>
        <?php if (($kegiatan['deleted_at'] ?? null) === null): ?>
            <?php if (($canUpdate ?? false)): ?><a class="btn btn-secondary" href="/kegiatan/<?= (int) $kegiatan['id'] ?>/edit">Ubah</a><?php endif; ?>
            <?php if (($canDelete ?? false)): ?><form method="post" action="/kegiatan/<?= (int) $kegiatan['id'] ?>/hapus" class="inline-form" data-confirm="Soft delete laporan ini?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Hapus</button></form><?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<div class="kpi-grid">
    <div class="kpi">
        <p class="label">Tanggal</p>
        <p class="value kpi-text"><?= e(format_date($kegiatan['tanggal_kegiatan'] ?? null)) ?></p>
        <p class="meta"><?= e((string) ($kegiatan['data_box'] ?? '')) ?></p>
    </div>
    <div class="kpi">
        <p class="label">Jenis</p>
        <p class="value kpi-text"><?= e($jenis) ?></p>
        <p class="meta"><?= e((string) ($kegiatan['subsistem_id'] ?? '')) ? 'Subsistem tertaut' : 'Tanpa subsistem' ?></p>
    </div>
    <div class="kpi">
        <p class="label">Petugas</p>
        <p class="value kpi-text"><?= e($petugas) ?></p>
        <p class="meta">Catatan lapangan</p>
    </div>
    <div class="kpi">
        <p class="label">Pelanggan</p>
        <p class="value kpi-text"><?= e((string) ($kegiatan['nama'] ?? '')) ?></p>
        <p class="meta"><?= e((string) ($kegiatan['nomor_meter'] ?? '')) ?></p>
    </div>
</div>

<section class="section-block">
    <h2>Ringkasan</h2>
    <div class="table-wrap">
        <table class="table">
            <tbody>
                <tr><th style="width:32%">ID Pelanggan</th><td><?= e((string) ($kegiatan['id_pelanggan'] ?? '')) ?></td></tr>
                <tr><th>No BA</th><td><?= e((string) ($kegiatan['no_ba'] ?? '')) ?></td></tr>
                <tr><th>Tarif / Daya</th><td><?= e((string) ($kegiatan['tarif_daya'] ?? '')) ?><?php if (!empty($kegiatan['daya'])): ?> · <?= e((string) $kegiatan['daya']) ?><?php endif; ?></td></tr>
                <tr><th>Alamat</th><td><?= nl2br(e((string) ($kegiatan['alamat'] ?? ''))) ?></td></tr>
                <tr><th>Telepon</th><td><?= e((string) ($kegiatan['telepon_pelanggan'] ?? '')) ?></td></tr>
                <tr><th>Jenis Kegiatan</th><td><?= e($jenis) ?></td></tr>
                <tr><th>Kondisi Box</th><td><?= e((string) ($kegiatan['kondisi_box'] ?? '')) ?></td></tr>
                <tr><th>Kondisi Meter</th><td><?= e((string) ($kegiatan['kondisi_meter'] ?? '')) ?></td></tr>
                <tr><th>Kondisi SR</th><td><?= e((string) ($kegiatan['kondisi_sr'] ?? '')) ?></td></tr>
                <tr><th>Shuntrip</th><td><?= e((string) ($kegiatan['shuntrip'] ?? '')) ?></td></tr>
                <tr><th>Pembatas</th><td><?= e((string) ($kegiatan['pembatas'] ?? '')) ?><?php if (!empty($kegiatan['merek_pembatas'])): ?> · <?= e((string) $kegiatan['merek_pembatas']) ?><?php endif; ?></td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <h2>Pengukuran</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Parameter</th><th>R</th><th>S</th><th>T</th></tr></thead>
            <tbody>
                <tr><th>Tegangan (V)</th><td class="numeric"><?= e((string) ($kegiatan['tegangan_r'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['tegangan_s'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['tegangan_t'] ?? '')) ?></td></tr>
                <tr><th>Arus (A)</th><td class="numeric"><?= e((string) ($kegiatan['arus_r'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['arus_s'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['arus_t'] ?? '')) ?></td></tr>
                <tr><th>Error CT</th><td class="numeric"><?= e((string) ($kegiatan['error_ct_r'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['error_ct_s'] ?? '')) ?></td><td class="numeric"><?= e((string) ($kegiatan['error_ct_t'] ?? '')) ?></td></tr>
            </tbody>
        </table>
    </div>
    <div class="table-wrap" style="margin-top:1rem;">
        <table class="table">
            <tbody>
                <tr><th style="width:32%">WBP</th><td><?= e((string) ($kegiatan['wbp'] ?? '')) ?></td></tr>
                <tr><th>LWBP1</th><td><?= e((string) ($kegiatan['lwbp1'] ?? '')) ?></td></tr>
                <tr><th>LWBP2</th><td><?= e((string) ($kegiatan['lwbp2'] ?? '')) ?></td></tr>
                <tr><th>Total</th><td><?= e((string) ($kegiatan['total'] ?? '')) ?></td></tr>
                <tr><th>kVarh</th><td><?= e((string) ($kegiatan['kvarh'] ?? '')) ?></td></tr>
                <tr><th>Error KWH</th><td><?= e((string) ($kegiatan['error_kwh'] ?? '')) ?></td></tr>
                <tr><th>Input Tegangan</th><td><?= e((string) ($kegiatan['input_tegangan'] ?? '')) ?></td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="section-block">
    <h2>Foto</h2>
    <?php if ($photos === []): ?>
        <p class="muted">Belum ada foto pada laporan ini.</p>
    <?php else: ?>
        <div class="photo-grid">
            <?php foreach ($photos as $field => $photo): ?>
                <div class="photo-slot">
                    <img src="<?= e((string) $photo['url']) ?>" alt="<?= e((string) $field) ?>">
                    <div class="photo-label"><?= e((string) $field) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section-block">
    <h2>Catatan &amp; modul</h2>
    <div class="table-wrap">
        <table class="table">
            <tbody>
                <tr><th style="width:32%">Peruntukan</th><td><?= nl2br(e((string) ($kegiatan['peruntukan'] ?? ''))) ?></td></tr>
                <tr><th>Kesimpulan</th><td><?= nl2br(e((string) ($kegiatan['kesimpulan'] ?? ''))) ?></td></tr>
                <tr><th>Pintu Luar Atas</th><td><?= e((string) ($kegiatan['pintu_luar_atas'] ?? '')) ?></td></tr>
                <tr><th>Pintu Luar Bawah</th><td><?= e((string) ($kegiatan['pintu_luar_bawah'] ?? '')) ?></td></tr>
                <tr><th>Terminal kWh</th><td><?= e((string) ($kegiatan['terminal_kwh'] ?? '')) ?></td></tr>
                <tr><th>Modem</th><td><?= e((string) ($kegiatan['modem'] ?? '')) ?></td></tr>
                <tr><th>Pergantian Modem</th><td><?= ($kegiatan['pergantian_modem'] ?? 0) ? 'Ya' : 'Tidak' ?><?php if (!empty($kegiatan['nomor_modem_baru'])): ?> · <?= e((string) $kegiatan['nomor_modem_baru']) ?><?php endif; ?></td></tr>
            </tbody>
        </table>
    </div>
</section>
