<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('siswa');
require_post();

$id = (int) ($_POST['id'] ?? 0);

$izin = db_one(
    "SELECT bukti_foto FROM pengajuan_izin WHERE id = ? AND siswa_id = ? AND status = 'pending'",
    'ii',
    [$id, $user['id']]
);

if ($izin === null) {
    flash('warning', 'Pengajuan tidak ditemukan atau sudah diproses sehingga tidak bisa dibatalkan.');
} else {
    db_exec("DELETE FROM pengajuan_izin WHERE id = ? AND siswa_id = ? AND status = 'pending'", 'ii', [$id, $user['id']]);
    if ($izin['bukti_foto']) {
        @unlink(UPLOAD_DIR . basename($izin['bukti_foto']));
    }
    flash('success', 'Pengajuan dibatalkan.');
}
redirect('views/siswa/izin.php');
