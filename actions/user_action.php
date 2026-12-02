<?php
require_once __DIR__ . '/../config/app.php';
$admin = require_role('admin');
require_post();

const BACK = 'views/admin/users.php';
$mode = $_POST['mode'] ?? 'save';

/* ---------------------------- HAPUS ---------------------------- */
if ($mode === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === $admin['id']) {
        flash('danger', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        redirect(BACK);
    }

    $files = db_all('SELECT bukti_foto FROM pengajuan_izin WHERE siswa_id = ? AND bukti_foto IS NOT NULL', 'i', [$id]);

    if (db_exec('DELETE FROM users WHERE id = ?', 'i', [$id]) > 0) {
        foreach ($files as $f) {
            @unlink(UPLOAD_DIR . basename($f['bukti_foto']));
        }
        flash('success', 'Pengguna berhasil dihapus.');
    } else {
        flash('warning', 'Pengguna tidak ditemukan.');
    }
    redirect(BACK);
}

/* ------------------------- TAMBAH / UBAH ------------------------ */
$id       = (int) ($_POST['id'] ?? 0);
$nama     = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';
$kelasId  = (int) ($_POST['kelas_id'] ?? 0);

$errors = [];
if ($nama === '' || mb_strlen($nama) > 100) {
    $errors[] = 'Nama wajib diisi (maks. 100 karakter).';
}
if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
    $errors[] = 'Username 3-30 karakter (huruf, angka, titik, strip, underscore).';
}
if (!in_array($role, ['admin', 'wali', 'siswa'], true)) {
    $errors[] = 'Role tidak valid.';
}
if ($id === 0 && strlen($password) < 6) {
    $errors[] = 'Password minimal 6 karakter.';
}
if ($id > 0 && $password !== '' && strlen($password) < 6) {
    $errors[] = 'Password baru minimal 6 karakter.';
}
if ($role === 'siswa') {
    if ($kelasId <= 0 || db_one('SELECT id FROM kelas WHERE id = ?', 'i', [$kelasId]) === null) {
        $errors[] = 'Siswa wajib memilih kelas yang valid.';
    }
} else {
    $kelasId = null;
}
if ($id === $admin['id'] && $role !== 'admin') {
    $errors[] = 'Anda tidak dapat mengubah role akun Anda sendiri.';
}

if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    redirect(BACK);
}

try {
    if ($id === 0) {
        db_exec(
            'INSERT INTO users (nama, username, password, role, kelas_id) VALUES (?, ?, ?, ?, ?)',
            'ssssi',
            [$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $kelasId]
        );
        flash('success', 'Pengguna baru berhasil ditambahkan.');
    } elseif ($password !== '') {
        db_exec(
            'UPDATE users SET nama = ?, username = ?, password = ?, role = ?, kelas_id = ? WHERE id = ?',
            'ssssii',
            [$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $kelasId, $id]
        );
        flash('success', 'Data pengguna dan password berhasil diperbarui.');
    } else {
        db_exec(
            'UPDATE users SET nama = ?, username = ?, role = ?, kelas_id = ? WHERE id = ?',
            'sssii',
            [$nama, $username, $role, $kelasId, $id]
        );
        flash('success', 'Data pengguna berhasil diperbarui.');
    }
} catch (mysqli_sql_exception $ex) {
    flash('danger', $ex->getCode() === 1062 ? 'Username sudah dipakai pengguna lain.' : 'Terjadi kesalahan saat menyimpan data.');
    error_log($ex->getMessage());
}

redirect(BACK);
