<?php
declare(strict_types=1);
/**
 * @var string $content
 * @var string $title
 * @var mixed $user
 * @var array<int,array<string,string>> $flashes
 */
$appName = config_get('app.name', 'AMR Lisna');
$appShortName = config_get('app.short_name', 'AMR Lisna');
$appLogo = config_get('app.logo', 'assets/img/logo.png');
$flashes = $flashes ?? get_flashes();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="AMR dan Assesment Lisna — pencatatan dan manajemen kegiatan lapangan.">
    <title><?= e($title) ?></title>
    <link rel="icon" type="image/png" href="/assets/img/logo.png">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="/" aria-label="Beranda <?= e($appName) ?>">
            <span class="brand-logo-wrap">
                <img class="brand-logo" src="<?= e($appLogo) ?>" alt="Logo <?= e($appName) ?>">
            </span>
            <span class="brand-text">
                <strong><?= e($appShortName) ?></strong>
                <small>AMR &amp; Assesment</small>
            </span>
        </a>
        <nav class="nav" aria-label="Navigasi utama">
            <a href="/" class="<?= e(($currentPage ?? '') === 'home' ? 'active' : '') ?>">Beranda</a>
            <?php if (is_logged_in()): ?>
                <a href="/home" class="<?= e(($currentPage ?? '') === 'home' ? 'active' : '') ?>">Dashboard</a>
                <?php if (has_permission('pelanggan.view')): ?><a href="/pelanggan">Pelanggan</a><?php endif; ?>
                <?php if (has_permission('kegiatan.view')): ?><a href="/kegiatan">Kegiatan</a><?php endif; ?>
                <?php if (has_permission('instansi.view')): ?><a href="/master/instansi">Master Instansi</a><?php endif; ?>
                <?php if (has_permission('subsistem.view')): ?><a href="/master/subsistem">Subsistem</a><?php endif; ?>
                <?php if (has_permission('user.view')): ?><a href="/user">Pengguna</a><?php endif; ?>
                <a href="/instansi">Pilih Instansi</a>
            <?php else: ?>
                <a href="/login">Masuk</a>
            <?php endif; ?>
            <a href="/health" class="<?= e(($currentPage ?? '') === 'health' ? 'active' : '') ?>">Status Sistem</a>
            <a href="/api/v1/health">API Health</a>
        </nav>
        <div class="topbar-user">
            <?php if (is_logged_in()): ?>
                <span class="muted small"><?= e((string) (current_user()['name'] ?? '')) ?></span>
                <form method="post" action="/logout" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="status">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="footer">
    <div class="container footer-inner">
        <span><?= e($appName) ?> · v<?= e(APP_VERSION) ?></span>
        <span>PHP native + MySQL/MariaDB · single database</span>
    </div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
