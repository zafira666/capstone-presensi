<?php
/**
 * Menyajikan foto bukti izin/sakit secara aman.
 * Folder uploads/ ditutup dari akses langsung; file hanya bisa dilihat oleh
 * pemilik (siswa), wali kelas terkait, atau admin.
 */
require_once __DIR__ . '/../config/app.php';
$user = require_login();

$id = (int) ($_GET['id'] ?? 0);
$izin = db_one(
    'SELECT i.siswa_id, i.bukti_foto, k.wali_id
     FROM pengajuan_izin i
     INNER JOIN users u ON u.id = i.siswa_id
     LEFT JOIN kelas k ON k.id = u.kelas_id
     WHERE i.id = ?',
    'i',
    [$id]
);

$allowed = $izin !== null && (
    $user['role'] === 'admin'
    || ($user['role'] === 'siswa' && (int) $izin['siswa_id'] === $user['id'])
    || ($user['role'] === 'wali' && (int) $izin['wali_id'] === $user['id'])
);

if (!$allowed || empty($izin['bukti_foto'])) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$path = UPLOAD_DIR . basename($izin['bukti_foto']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
