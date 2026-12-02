<?php
require_once __DIR__ . '/../config/app.php';
require_post();

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    flash('danger', 'Username dan password wajib diisi.');
    redirect('login.php');
}

$user = db_one('SELECT id, nama, username, password, role, kelas_id FROM users WHERE username = ?', 's', [$username]);

// Pesan error sengaja dibuat sama agar tidak membocorkan username yang valid.
if ($user === null || !password_verify($password, $user['password'])) {
    usleep(400000); // perlambat percobaan brute force
    flash('danger', 'Login gagal: username atau password salah.');
    redirect('login.php');
}

session_regenerate_id(true); // cegah session fixation
$_SESSION['user'] = [
    'id'       => (int) $user['id'],
    'nama'     => $user['nama'],
    'username' => $user['username'],
    'role'     => $user['role'],
    'kelas_id' => $user['kelas_id'] !== null ? (int) $user['kelas_id'] : null,
];

redirect(home_path($user['role']));
