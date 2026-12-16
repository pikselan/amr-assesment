<?php
declare(strict_types=1);
/**
 * @var string $appName
 * @var string $appShortName
 */
$features = [
    [
        'icon' => 'users',
        'title' => 'Data Pelanggan',
        'description' => 'Pelacakan pelanggan, meter, modem, box, dan tarif dalam satu daftar per instansi.',
    ],
    [
        'icon' => 'clipboard',
        'title' => 'Form Kegiatan',
        'description' => 'Rekam kegiatan lapangan lengkap: kondisi, pengukuran, seal, dan ringkasan pekerjaan.',
    ],
    [
        'icon' => 'camera',
        'title' => 'Foto & GPS',
        'description' => 'Unggah bukti foto kegiatan dan ambil koordinat lokasi langsung dari browser.',
    ],
    [
        'icon' => 'file-csv',
        'title' => 'Import / Export',
        'description' => 'Import pelanggan dalam batch dan ekspor laporan kegiatan berdasarkan rentang tanggal.',
    ],
    [
        'icon' => 'plug',
        'title' => 'API v1',
        'description' => 'Endpoint JSON yang siap dipakai untuk aplikasi Android pada tahap berikutnya.',
    ],
    [
        'icon' => 'shield',
        'title' => '4 Role',
        'description' => 'Superadmin, admin, staff, dan petugas dengan batas hak akses yang jelas.',
    ],
];
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">Portal lapangan · single database</p>
        <h1>AMR dan Assesment Lisna</h1>
        <p class="lead">Rekam, pantau, dan laporkan kegiatan lapangan listrik dari satu aplikasi web. Data pelanggan dan laporan kegiatan dikelola per instansi namun tetap terpusat.</p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="/health">Periksa status sistem</a>
            <a class="btn btn-secondary" href="/api/v1/health">API Health</a>
        </div>
    </div>
    <div class="hero-panel" aria-label="Ringkasan aplikasi">
        <div class="hero-panel-row"><span>Model</span><strong>PHP native</strong></div>
        <div class="hero-panel-row"><span>Database</span><strong>MySQL / MariaDB</strong></div>
        <div class="hero-panel-row"><span>Akses</span><strong>Web + API v1</strong></div>
        <div class="hero-panel-row"><span>Status</span><strong class="badge badge-success">Web + API v1 siap</strong></div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Kapabilitas utama</p>
            <h2>Semua proses lapangan di satu tempat</h2>
        </div>
    </div>
    <div class="grid grid-3">
        <?php foreach ($features as $feature): ?>
            <article class="card feature-card">
                <span class="feature-icon" aria-hidden="true"><?= e($feature['icon']) ?></span>
                <h3><?= e($feature['title']) ?></h3>
                <p><?= e($feature['description']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="callout">
        <div>
            <h2>Fondasi yang sudah siap</h2>
            <p>Skema database tunggal, master instansi/subsistem, role &amp; permission, definisi field form, serta alur instalasi sudah disiapkan. Modul login, pelanggan, kegiatan, dan API dibangun secara bertahap sesuai rencana batch.</p>
        </div>
        <a class="btn btn-secondary" href="https://github.com/pikselan/amr-assesment">Dokumentasi proyek</a>
    </div>
</section>
