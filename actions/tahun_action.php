<?php
require_once __DIR__ . '/../config/app.php';
require_role('admin');
require_post();

const BACK = 'views/admin/tahun_ajaran.php';
$mode = $_POST['mode'] ?? 'save';
$id   = (int) ($_POST['id'] ?? 0);

if ($mode === 'delete') {
    try {
        db_exec('DELETE FROM tahun_ajaran WHERE id = ?', 'i', [$id]);
        flash('success', 'Tahun ajaran dihapus.');
    } catch (mysqli_sql_exception $ex) {
        flash('danger', 'Tidak dapat dihapus karena masih dipakai oleh data kelas.');
    }
    redirect(BACK);
}

$nama     = trim($_POST['nama'] ?? '');
$semester = $_POST['semester'] ?? '';
$aktif    = isset($_POST['aktif']) ? 1 : 0;

$errors = [];
if (!preg_match('/^(\d{4})\/(\d{4})$/', $nama, $m) || (int) $m[2] !== (int) $m[1] + 1) {
    $errors[] = 'Format tahun ajaran harus seperti 2026/2027.';
}
if (!in_array($semester, ['Ganjil', 'Genap'], true)) {
    $errors[] = 'Semester tidak valid.';
}
if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    redirect(BACK);
}

$conn = db();
$conn->begin_transaction();
try {
    if ($aktif === 1) {
        db_exec('UPDATE tahun_ajaran SET aktif = 0');
    }
    if ($id === 0) {
        db_exec('INSERT INTO tahun_ajaran (nama, semester, aktif) VALUES (?, ?, ?)', 'ssi', [$nama, $semester, $aktif]);
    } else {
        db_exec('UPDATE tahun_ajaran SET nama = ?, semester = ?, aktif = ? WHERE id = ?', 'ssii', [$nama, $semester, $aktif, $id]);
    }
    $conn->commit();
    flash('success', 'Tahun ajaran berhasil disimpan.');
} catch (mysqli_sql_exception $ex) {
    $conn->rollback();
    flash('danger', $ex->getCode() === 1062 ? 'Kombinasi tahun ajaran dan semester sudah ada.' : 'Gagal menyimpan data.');
    error_log($ex->getMessage());
}
redirect(BACK);
