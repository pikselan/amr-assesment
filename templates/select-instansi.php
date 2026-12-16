<?php
declare(strict_types=1);
/** @var array<int,array{instansi:array<string,mixed>,subsistems:array<int,array<string,mixed>>}> $choices */
$selectedInstansi = isset($selectedInstansi) ? (int) $selectedInstansi : null;
$selectedSubsistem = isset($selectedSubsistem) ? (int) $selectedSubsistem : null;
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Pilihan akses</p>
        <h1>Pilih instansi</h1>
        <p class="muted">Pilih instansi (dan subsistem, bila ada) yang akan digunakan di sesi ini. Pilihan dapat diubah kapan saja.</p>
    </div>
</section>
<div class="instansi-grid">
    <?php foreach ($choices as $choice): ?>
        <?php $instansi = $choice['instansi']; $subsistems = $choice['subsistems']; ?>
        <form method="post" action="/instansi/select" class="section-block instansi-card">
            <?= csrf_field() ?>
            <input type="hidden" name="instansi_id" value="<?= (int) $instansi['id'] ?>">
            <fieldset>
                <legend><?= e($instansi['nama']) ?> <span class="muted">· <?= e($instansi['kode']) ?></span></legend>
                <?php if ($subsistems === []): ?>
                    <p class="muted small">Belum ada subsistem aktif untuk instansi ini.</p>
                <?php endif; ?>
                <?php foreach ($subsistems as $sub): ?>
                    <label class="checkbox-row">
                        <input type="radio" name="subsistem_id" value="<?= (int) $sub['id'] ?>"
                            <?= (int) $sub['id'] === $selectedSubsistem && $selectedInstansi === (int) $instansi['id'] ? 'checked' : '' ?>>
                        <span>
                            <strong><?= e($sub['nama']) ?></strong><br>
                            <span class="muted small"><?= e($sub['kode']) ?><?= $sub['deskripsi'] !== null && $sub['deskripsi'] !== '' ? ' — ' . e($sub['deskripsi']) : '' ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Gunakan pilihan ini</button>
            </div>
        </form>
    <?php endforeach; ?>
</div>
<p class="muted small">Instansi aktif: <?= e(implode(', ', array_map(static fn (array $c): string => (string) $c['instansi']['nama'], $choices))) ?>.</p>
