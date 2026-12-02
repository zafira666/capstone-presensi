<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('siswa');
require_post();

const BACK = 'views/siswa/izin.php';

$jenis   = $_POST['jenis'] ?? '';
$mulai   = $_POST['tanggal_mulai'] ?? '';
$selesai = $_POST['tanggal_selesai'] ?? '';
$alasan  = trim($_POST['alasan'] ?? '');

$errors = [];

$siswa = db_one('SELECT id, kelas_id FROM users WHERE id = ?', 'i', [$user['id']]);
if ($siswa === null || $siswa['kelas_id'] === null) {
    $errors[] = 'Akun Anda belum terdaftar pada kelas. Hubungi admin.';
}

if (!in_array($jenis, ['izin', 'sakit'], true)) {
    $errors[] = 'Jenis pengajuan tidak valid.';
}

if (!valid_date($mulai) || !valid_date($selesai)) {
    $errors[] = 'Tanggal mulai dan selesai wajib diisi dengan benar.';
} else {
    if ($selesai < $mulai) {
        $errors[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    }
    if ($mulai < date('Y-m-d', strtotime('-7 days'))) {
        $errors[] = 'Pengajuan tidak dapat dibuat untuk tanggal lebih dari 7 hari yang lalu.';
    }
    if (count(school_days($mulai, $selesai)) > 14) {
        $errors[] = 'Maksimal 14 hari sekolah per pengajuan.';
    }
    $overlap = db_one(
        "SELECT id FROM pengajuan_izin
         WHERE siswa_id = ? AND status IN ('pending','disetujui')
           AND tanggal_mulai <= ? AND tanggal_selesai >= ? LIMIT 1",
        'iss',
        [$user['id'], $selesai, $mulai]
    );
    if ($overlap !== null) {
        $errors[] = 'Sudah ada pengajuan (menunggu/disetujui) pada rentang tanggal tersebut.';
    }
}

if (mb_strlen($alasan) < 10) {
    $errors[] = 'Alasan minimal 10 karakter.';
}

/* ---- Validasi file bukti (ekstensi dipaksa dari MIME asli, bukan dari nama file) ---- */
$ext = null;
$file = $_FILES['bukti'] ?? null;
if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'Foto bukti (surat dokter/izin) wajib diunggah.';
} elseif ($file['size'] > MAX_UPLOAD_BYTES) {
    $errors[] = 'Ukuran foto bukti maksimal 2 MB.';
} else {
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $errors[] = 'Foto bukti harus berupa gambar JPG atau PNG.';
    } else {
        $ext = $allowed[$mime];
    }
}

if ($errors) {
    foreach ($errors as $msg) {
        flash('danger', $msg);
    }
    remember_input($_POST);
    redirect(BACK);
}

$filename = bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
    flash('danger', 'Gagal menyimpan file bukti. Periksa izin folder uploads/.');
    remember_input($_POST);
    redirect(BACK);
}

try {
    db_exec(
        'INSERT INTO pengajuan_izin (siswa_id, jenis, tanggal_mulai, tanggal_selesai, alasan, bukti_foto) VALUES (?, ?, ?, ?, ?, ?)',
        'isssss',
        [$user['id'], $jenis, $mulai, $selesai, $alasan, $filename]
    );
    flash('success', 'Pengajuan berhasil dikirim. Menunggu persetujuan wali kelas.');
} catch (mysqli_sql_exception $ex) {
    @unlink(UPLOAD_DIR . $filename);
    error_log($ex->getMessage());
    flash('danger', 'Terjadi kesalahan saat menyimpan pengajuan.');
}
redirect(BACK);
