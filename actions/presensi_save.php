<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('wali');
require_post();

$kelasId = (int) ($_POST['kelas_id'] ?? 0);
$tanggal = $_POST['tanggal'] ?? '';
$back    = 'views/wali/presensi.php?' . http_build_query(['kelas_id' => $kelasId, 'tanggal' => $tanggal]);

$errors = [];
if (db_one('SELECT id FROM kelas WHERE id = ? AND wali_id = ?', 'ii', [$kelasId, $user['id']]) === null) {
    $errors[] = 'Anda bukan wali kelas dari kelas tersebut.';
}
if (!valid_date($tanggal)) {
    $errors[] = 'Tanggal presensi tidak valid.';
} else {
    if ($tanggal > date('Y-m-d')) {
        $errors[] = 'Presensi tidak boleh diisi untuk tanggal yang belum terjadi.';
    }
    if ((int) date('N', strtotime($tanggal)) > 5) {
        $errors[] = 'Tanggal tersebut jatuh pada akhir pekan (bukan hari sekolah).';
    }
}
if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    redirect($back);
}

$statusInput = $_POST['status'] ?? [];
$ketInput    = $_POST['ket'] ?? [];
$allowed     = ['hadir', 'izin', 'sakit', 'alpa'];

$siswaList = db_all("SELECT id FROM users WHERE role = 'siswa' AND kelas_id = ?", 'i', [$kelasId]);
$locked    = array_column(
    db_all('SELECT siswa_id FROM presensi WHERE kelas_id = ? AND tanggal = ? AND izin_id IS NOT NULL', 'is', [$kelasId, $tanggal]),
    'siswa_id'
);

$conn = db();
$conn->begin_transaction();
try {
    $saved = 0;
    foreach ($siswaList as $s) {
        $sid = (int) $s['id'];
        if (in_array($sid, array_map('intval', $locked), true)) {
            continue; // sudah terisi otomatis dari izin yang disetujui
        }
        $status = $statusInput[$sid] ?? '';
        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Status siswa #' . $sid . ' belum dipilih.');
        }
        $ket = trim($ketInput[$sid] ?? '');
        db_exec(
            'INSERT INTO presensi (siswa_id, kelas_id, tanggal, status, keterangan, dicatat_oleh)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan), dicatat_oleh = VALUES(dicatat_oleh)',
            'iisssi',
            [$sid, $kelasId, $tanggal, $status, $ket !== '' ? mb_substr($ket, 0, 255) : null, $user['id']]
        );
        $saved++;
    }
    $conn->commit();
    flash('success', "Presensi {$saved} siswa pada " . tgl_indo($tanggal) . ' berhasil disimpan.');
} catch (Throwable $ex) {
    $conn->rollback();
    error_log($ex->getMessage());
    flash('danger', 'Gagal menyimpan presensi: ' . $ex->getMessage());
}
redirect($back);
