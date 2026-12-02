<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Rekap Presensi';
$activeMenu = 'rekap';
$kelasOptions = all_kelas();

include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../partials/rekap.php';
include __DIR__ . '/../layout/footer.php';
