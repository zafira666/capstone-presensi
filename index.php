<?php
require_once __DIR__ . '/config/app.php';

$user = current_user();
redirect($user ? home_path($user['role']) : 'login.php');
