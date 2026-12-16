<?php
declare(strict_types=1);
/** @var string $title */
$returnUrl = (string) ($redirect ?? '');
?>
<section class="auth-wrap section-block">
    <p class="eyebrow">Akses karyawan</p>
    <h1>Masuk ke AMR Lisna</h1>
    <p class="muted">Gunakan email dan kata sandi akun yang diberikan administrator instansi.</p>
    <form method="post" action="/login" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" autocomplete="username" placeholder="nama@instansi.example" required>
        </div>
        <div class="form-group">
            <label for="password">Kata sandi</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" placeholder="••••••••" required>
        </div>
        <?php if ($returnUrl !== '' && $returnUrl[0] === '/'): ?>
            <p class="field-help">Setelah masuk, Anda akan kembali ke <?= e($returnUrl) ?>.</p>
        <?php endif; ?>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Masuk</button>
            <a class="btn btn-secondary" href="/">Ke halaman utama</a>
        </div>
    </form>
    <p class="muted small">Pembatasan percobaan login berlaku setelah 5 kali salah dalam 15 menit.</p>
</section>
