<?php
declare(strict_types=1);
/**
 * @var array<string,mixed> $checks
 */
$checks = $checks ?? [];
$ok = !empty($checks['ok']);
$rows = [
    ['PHP version', $checks['php_version'] ?? '—'],
    ['Zona waktu', $checks['app_timezone'] ?? '—'],
    ['Database', !empty($checks['database']['ok']) ? 'Terhubung' : 'Gagal — ' . ($checks['database']['message'] ?? 'unknown')],
    ['Tabel', !empty($checks['tables']['ok']) ? ($checks['tables']['count'] ?? 0) . ' tabel ditemukan' : 'Tabel hilang: ' . implode(', ', (array) ($checks['tables']['missing'] ?? []))],
    ['Versi skema', $checks['schema_version'] ?? 'Belum tercatat'],
    ['Upload writable', !empty($checks['uploads_writable']) ? 'Ya' : 'Tidak'],
    ['Sesi', $checks['session'] === PHP_SESSION_ACTIVE ? 'Aktif' : 'Belum aktif'],
];
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Operasional</p>
        <h1>Status Sistem</h1>
        <p class="muted">Pemeriksaan koneksi database, tabel wajib, dan direktori upload.</p>
    </div>
    <span class="badge <?= $ok ? 'badge-success' : 'badge-danger' ?>"><?= $ok ? 'Sehat' : 'Perlu perhatian' ?></span>
</section>

<section class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Komponen</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($rows as [$label, $value]): ?>
                    <tr>
                        <td><?= e($label) ?></td>
                        <td><?= e($value) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<p class="muted small">Endpoint JSON tersedia di <code>/health.json</code> dan <code>/api/v1/health</code>.</p>
