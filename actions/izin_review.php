<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role(['admin', 'wali']);
require_post();

$back     = 'views/' . $user['role'] . '/izin.php';
$id       = (int) ($_POST['id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$catatan  = trim($_POST['catatan'] ?? '');

if (!in_array($decision, ['disetujui', 'ditolak'], true)) {
    flash('danger', 'Keputusan tidak valid.');
    redirect($back);
}
if ($decision === 'ditolak' && $catatan === '') {
    flash('danger', 'Catatan wajib diisi ketika menolak pengajuan.');
    redirect($back);
}

$izin = db_one(
    'SELECT i.*, u.kelas_id, k.wali_id
     FROM pengajuan_izin i
     INNER JOIN users u ON u.id = i.siswa_id
     INNER JOIN kelas k ON k.id = u.kelas_id
     WHERE i.id = ?',
    'i',
    [$id]
);

if ($izin === null) {
    flash('danger', 'Pengajuan tidak ditemukan.');
    redirect($back);
}
// Wali kelas hanya boleh memproses siswa di kelasnya; admin bertindak sebagai piket.
if ($user['role'] === 'wali' && (int) $izin['wali_id'] !== $user['id']) {
    flash('danger', 'Pengajuan ini bukan milik siswa di kelas Anda.');
    redirect($back);
}
if ($izin['status'] !== 'pending') {
    flash('warning', 'Pengajuan ini sudah diproses sebelumnya.');
    redirect($back);
}

$conn = db();
$conn->begin_transaction();
try {
    db_exec(
        "UPDATE pengajuan_izin
         SET status = ?, catatan_approver = ?, approved_by = ?, approved_at = NOW()
         WHERE id = ? AND status = 'pending'",
        'ssii',
        [$decision, $catatan !== '' ? $catatan : null, $user['id'], $id]
    );

    // Integritas data: izin disetujui -> presensi hari sekolah pada rentang tanggal otomatis terisi.
    if ($decision === 'disetujui') {
        $ket = 'Berdasarkan pengajuan #' . $id;
        foreach (school_days($izin['tanggal_mulai'], $izin['tanggal_selesai']) as $tgl) {
            db_exec(
                'INSERT INTO presensi (siswa_id, kelas_id, tanggal, status, keterangan, izin_id, dicatat_oleh)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan),
                                         izin_id = VALUES(izin_id), dicatat_oleh = VALUES(dicatat_oleh)',
                'iisssii',
                [$izin['siswa_id'], $izin['kelas_id'], $tgl, $izin['jenis'], $ket, $id, $user['id']]
            );
        }
    }

    $conn->commit();
    flash('success', $decision === 'disetujui'
        ? 'Pengajuan disetujui. Presensi siswa otomatis diperbarui.'
        : 'Pengajuan ditolak.');
} catch (Throwable $ex) {
    $conn->rollback();
    error_log($ex->getMessage());
    flash('danger', 'Terjadi kesalahan saat memproses pengajuan.');
}
redirect($back);
