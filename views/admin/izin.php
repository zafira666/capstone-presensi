<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Persetujuan Izin / Sakit (Piket)';
$activeMenu = 'izin';

include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../partials/izin_review.php';
include __DIR__ . '/../layout/footer.php';
