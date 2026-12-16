<?php
declare(strict_types=1);
/**
 * @var array<string,mixed> $error
 */
$error = $error ?? [];
$status = (int) ($error['status'] ?? 500);
$code = (string) ($error['code'] ?? 'UNKNOWN');
$message = (string) ($error['message'] ?? 'Terjadi kesalahan.');
$details = $error['details'] ?? [];
?>
<section class="page-header">
    <div>
        <p class="eyebrow">Kode <?= e((string) $status) ?> · <?= e($code) ?></p>
        <h1>Terjadi kesalahan</h1>
        <p class="muted"><?= e($message) ?></p>
    </div>
</section>
<?php if (is_array($details) && $details !== []): ?>
<section class="card">
    <h2 class="card-title">Detail</h2>
    <pre class="code-block"><?= e(print_r($details, true)) ?></pre>
</section>
<?php endif; ?>
<div class="empty-state">
    <a class="btn btn-primary" href="/">Kembali ke beranda</a>
</div>
