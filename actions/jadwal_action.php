<?php
require_once __DIR__ . '/../config/app.php';
require_role('admin');
require_post();

$mode    = $_POST['mode'] ?? 'save';
$id      = (int) ($_POST['id'] ?? 0);
$kelasId = (int) ($_POST['kelas_id'] ?? 0);
$back    = 'views/admin/jadwal.php?kelas_id=' . $kelasId;

if ($mode === 'delete') {
    db_exec('DELETE FROM jadwal_pelajaran WHERE id = ?', 'i', [$id]);
    flash('success', 'Jadwal dihapus.');
    redirect($back);
}

$hari   = $_POST['hari'] ?? '';
$mulai  = $_POST['jam_mulai'] ?? '';
$selesai = $_POST['jam_selesai'] ?? '';
$mapel  = trim($_POST['mata_pelajaran'] ?? '');
$guru   = trim($_POST['guru_pengajar'] ?? '');

$errors = [];
if (db_one('SELECT id FROM kelas WHERE id = ?', 'i', [$kelasId]) === null) {
    $errors[] = 'Kelas tidak valid.';
}
if (!in_array($hari, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'], true)) {
    $errors[] = 'Hari tidak valid.';
}
if (!preg_match('/^\d{2}:\d{2}$/', $mulai) || !preg_match('/^\d{2}:\d{2}$/', $selesai)) {
    $errors[] = 'Format jam tidak valid.';
} elseif ($selesai <= $mulai) {
    $errors[] = 'Jam selesai harus lebih besar dari jam mulai.';
}
if ($mapel === '' || $guru === '') {
    $errors[] = 'Mata pelajaran dan guru pengajar wajib diisi.';
}

if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    redirect($back);
}

if ($id === 0) {
    db_exec(
        'INSERT INTO jadwal_pelajaran (kelas_id, hari, jam_mulai, jam_selesai, mata_pelajaran, guru_pengajar) VALUES (?, ?, ?, ?, ?, ?)',
        'isssss',
        [$kelasId, $hari, $mulai, $selesai, $mapel, $guru]
    );
} else {
    db_exec(
        'UPDATE jadwal_pelajaran SET kelas_id = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, mata_pelajaran = ?, guru_pengajar = ? WHERE id = ?',
        'isssssi',
        [$kelasId, $hari, $mulai, $selesai, $mapel, $guru, $id]
    );
}
flash('success', 'Jadwal pelajaran berhasil disimpan.');
redirect($back);
