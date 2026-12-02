<?php
require_once __DIR__ . '/config/app.php';

if ($user = current_user()) {
    redirect(home_path($user['role']));
}
$flashes = get_flashes();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
<main class="auth-card">
    <div class="auth-brand">
        <div class="logo">SP</div>
        <h1><?= e(APP_NAME) ?></h1>
        <p>Sistem Presensi &amp; Pengajuan Izin/Sakit Siswa</p>
    </div>

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('actions/login_process.php')) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username / NIS</label>
            <input type="text" id="username" name="username" required autocomplete="username" autofocus>
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
            <small class="field-error"></small>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
    <p class="auth-foot"><?= e(APP_SCHOOL) ?> &middot; T.A. 2026/2027</p>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
