<?php
require_once __DIR__ . '/../config/app.php';
require_role('admin');
require_post();

const BACK = 'views/admin/kelas.php';
$mode = $_POST['mode'] ?? 'save';
$id   = (int) ($_POST['id'] ?? 0);

if ($mode === 'delete') {
    db_exec('DELETE FROM kelas WHERE id = ?', 'i', [$id]);
    flash('success', 'Kelas dihapus (jadwal & presensi kelas ikut terhapus, siswa menjadi tanpa kelas).');
    redirect(BACK);
}

$nama    = trim($_POST['nama_kelas'] ?? '');
$tahunId = (int) ($_POST['tahun_ajaran_id'] ?? 0);
$waliId  = (int) ($_POST['wali_id'] ?? 0);

$errors = [];
if ($nama === '' || mb_strlen($nama) > 30) {
    $errors[] = 'Nama kelas wajib diisi (maks. 30 karakter).';
}
if (db_one('SELECT id FROM tahun_ajaran WHERE id = ?', 'i', [$tahunId]) === null) {
    $errors[] = 'Tahun ajaran tidak valid.';
}
if ($waliId > 0 && db_one("SELECT id FROM users WHERE id = ? AND role = 'wali'", 'i', [$waliId]) === null) {
    $errors[] = 'Wali kelas tidak valid.';
}
$waliId = $waliId > 0 ? $waliId : null;

if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    redirect(BACK);
}

try {
    if ($id === 0) {
        db_exec('INSERT INTO kelas (nama_kelas, tahun_ajaran_id, wali_id) VALUES (?, ?, ?)', 'sii', [$nama, $tahunId, $waliId]);
    } else {
        db_exec('UPDATE kelas SET nama_kelas = ?, tahun_ajaran_id = ?, wali_id = ? WHERE id = ?', 'siii', [$nama, $tahunId, $waliId, $id]);
    }
    flash('success', 'Data kelas berhasil disimpan.');
} catch (mysqli_sql_exception $ex) {
    flash('danger', $ex->getCode() === 1062 ? 'Nama kelas sudah ada pada tahun ajaran tersebut.' : 'Gagal menyimpan data.');
    error_log($ex->getMessage());
}
redirect(BACK);
