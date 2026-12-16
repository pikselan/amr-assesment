<?php
declare(strict_types=1);
/** @var array<string,mixed> $pelanggan */
$fields = [
    ['ID Pelanggan', 'id_pelanggan'],
    ['Nama', 'nama'],
    ['Alamat', 'alamat'],
    ['Telepon', 'telepon'],
    ['Tarif', 'tarif_daya'],
    ['Daya', 'daya'],
    ['Nomor Meter', 'nomor_meter'],
    ['Merk Meter', 'merk_meter'],
    ['Tipe Meter', 'type_meter'],
    ['Nomor Modem', 'nomor_modem'],
    ['Merk Modem', 'merk_modem'],
    ['Tipe Modem', 'type_modem'],
    ['Provider GSM', 'provider'],
    ['Nomor GSM', 'gsm'],
    ['Berkas', 'berkas'],
    ['Nomor Box', 'nomor_box'],
    ['Nomor Urut', 'nomor_urut'],
    ['Kode Box', 'kode_box'],
    ['Nomor Map', 'nomor_map'],
    ['Status', 'status'],
];
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Detail data</p>
        <h1><?= e((string) ($pelanggan['nama'] ?? 'Pelanggan')) ?></h1>
        <p class="muted">ID <?= e((string) ($pelanggan['id_pelanggan'] ?? '')) ?> · <?= e((string) ($pelanggan['instansi_nama'] ?? '—')) ?></p>
    </div>
    <div class="toolbar">
        <a class="btn btn-secondary" href="/pelanggan">Kembali</a>
        <a class="btn btn-primary" href="/pelanggan/<?= (int) $pelanggan['id'] ?>/edit">Ubah</a>
    </div>
</section>
<div class="kpi-grid">
    <div class="kpi">
        <p class="label">Laporan kegiatan</p>
        <p class="value"><?= format_number($kegiatan) ?></p>
        <p class="meta">sudah dicatat</p>
    </div>
    <div class="kpi">
        <p class="label">Status</p>
        <p class="value kpi-text"><?= e((string) ($pelanggan['status'] ?? '')) ?></p>
        <p class="meta">data pelanggan</p>
    </div>
</div>
<section class="section-block">
    <table class="table">
        <tbody>
        <?php foreach ($fields as [$label, $key]): ?>
            <tr>
                <th style="width:34%;"><?= e($label) ?></th>
                <td><?= e((string) ($pelanggan[$key] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
