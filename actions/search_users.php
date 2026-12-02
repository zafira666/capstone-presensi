<?php
/** Endpoint AJAX live search pengguna (dipakai views/admin/users.php). */
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');

$filters = [
    'q'    => trim($_GET['q'] ?? ''),
    'role' => in_array($_GET['role'] ?? '', ['admin', 'wali', 'siswa'], true) ? $_GET['role'] : '',
];

$total = count_users($filters);
$rows  = list_users($filters, 50, 0);

ob_start();
include __DIR__ . '/../views/partials/user_rows.php';
$html = ob_get_clean();

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['html' => $html, 'total' => $total, 'shown' => count($rows)]);
