<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('wali');
$pageTitle  = 'Rekap Presensi Kelas';
$activeMenu = 'rekap';
$kelasOptions = wali_kelas($user['id']);

include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../partials/rekap.php';
include __DIR__ . '/../layout/footer.php';
