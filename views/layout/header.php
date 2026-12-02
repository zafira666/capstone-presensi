<?php
/**
 * Layout pembuka. Variabel yang diharapkan dari halaman pemanggil:
 *   $user        => hasil require_role()
 *   $pageTitle   => judul halaman
 *   $activeMenu  => key menu yang aktif
 */
$flashes = get_flashes();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar no-print" id="sidebar">
        <div class="sidebar-brand">
            <span class="logo">SP</span>
            <span><?= e(APP_NAME) ?><small><?= e(role_label($user['role'])) ?></small></span>
        </div>
        <nav class="sidebar-nav">
            <?php foreach (menu_items($user['role']) as [$key, $label, $path]): ?>
                <a href="<?= e(url($path)) ?>" class="<?= $key === $activeMenu ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <strong><?= e($user['nama']) ?></strong>
            <small><?= e($user['username']) ?></small>
            <form method="post" action="<?= e(url('actions/logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-light btn-block">Logout</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topbar no-print">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu">&#9776;</button>
            <h1><?= e($pageTitle) ?></h1>
            <span class="topbar-date"><?= e(hari_indo(date('Y-m-d')) . ', ' . tgl_indo(date('Y-m-d'))) ?></span>
        </header>

        <main class="content">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
            <?php endforeach; ?>
