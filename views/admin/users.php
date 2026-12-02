<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Kelola Pengguna';
$activeMenu = 'users';

$filters = [
    'q'    => trim($_GET['q'] ?? ''),
    'role' => in_array($_GET['role'] ?? '', ['admin', 'wali', 'siswa'], true) ? $_GET['role'] : '',
];
$pg   = paginate(count_users($filters), (int) ($_GET['page'] ?? 1));
$rows = list_users($filters, $pg['perPage'], $pg['offset']);
$kelasList = all_kelas();

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <div class="card-head">
        <form method="get" class="filter-bar" id="userFilter">
            <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari nama / username..."
                   data-live-search data-endpoint="<?= e(url('actions/search_users.php')) ?>"
                   data-target="#userRows" data-pager="#userPager" data-info="#userInfo" autocomplete="off">
            <select name="role" data-autosubmit>
                <option value="">Semua role</option>
                <?php foreach (['admin', 'wali', 'siswa'] as $r): ?>
                    <option value="<?= $r ?>" <?= $filters['role'] === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Cari</button>
        </form>
        <button type="button" class="btn btn-primary" data-modal-open="modalUser" data-title="Tambah Pengguna">+ Tambah Pengguna</button>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Nama</th><th>Username / NIS</th><th>Role</th><th>Kelas</th><th class="no-print">Aksi</th></tr>
            </thead>
            <tbody id="userRows"><?php include __DIR__ . '/../partials/user_rows.php'; ?></tbody>
        </table>
    </div>
    <p class="muted" id="userInfo">Total <?= $pg['total'] ?> pengguna &middot; halaman <?= $pg['page'] ?> dari <?= $pg['pages'] ?></p>
    <div id="userPager"><?= render_pagination($pg, array_filter($filters, 'strlen')) ?></div>
</section>

<div class="modal" id="modalUser" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head">
            <h3 data-modal-title>Tambah Pengguna</h3>
            <button type="button" class="modal-x" data-modal-close aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?= e(url('actions/user_action.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="save">
            <input type="hidden" name="id" value="">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" required maxlength="100">
                <small class="field-error"></small>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Username / NIS</label>
                    <input type="text" name="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9._-]+" data-msg-pattern="Hanya huruf, angka, titik, strip, underscore.">
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" required>
                        <option value="">-- pilih --</option>
                        <option value="admin">Admin / Kurikulum</option>
                        <option value="wali">Wali Kelas</option>
                        <option value="siswa">Siswa</option>
                    </select>
                    <small class="field-error"></small>
                </div>
            </div>
            <div class="form-group" data-for-role="siswa" hidden>
                <label>Kelas (khusus siswa)</label>
                <select name="kelas_id">
                    <option value="">-- pilih kelas --</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= (int) $k['id'] ?>"><?= e($k['nama_kelas'] . ' (' . $k['tahun'] . ' ' . $k['semester'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Password <small class="muted" data-edit-hint hidden>(kosongkan jika tidak diubah)</small></label>
                <input type="password" name="password" minlength="6" data-required-create autocomplete="new-password">
                <small class="field-error"></small>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
