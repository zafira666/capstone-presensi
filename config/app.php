<?php
/**
 * Bootstrap aplikasi: konstanta, session, helper umum, autentikasi (middleware).
 * Wajib di-require di setiap halaman / action.
 */

const APP_NAME        = 'SiPresensi';
const APP_SCHOOL      = 'SMK Negeri Contoh - PPLG';
const BASE_URL        = '/capstone_presensi';   // ubah jika nama folder project berbeda
const UPLOAD_DIR      = __DIR__ . '/../uploads/';
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;        // 2 MB
const PER_PAGE        = 10;

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/queries.php';

/* ------------------------------------------------------------------ */
/* Helper umum                                                         */
/* ------------------------------------------------------------------ */

/** Escape output HTML (cegah XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Simpan input form agar tidak hilang ketika validasi server gagal. */
function remember_input(array $data): void
{
    $_SESSION['old'] = $data;
}

function pull_old_input(): array
{
    $old = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    return $old;
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Pastikan request POST + token CSRF valid. */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Metode tidak diizinkan.');
    }
    $token   = (string) ($_POST['csrf_token'] ?? '');
    $session = (string) ($_SESSION['csrf'] ?? '');
    // Token sesi kosong = belum pernah membuka form -> tolak (hash_equals('', '') bernilai true).
    if ($session === '' || !hash_equals($session, $token)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Silakan muat ulang halaman.');
    }
}

/* ------------------------------------------------------------------ */
/* Autentikasi & otorisasi (session guard / middleware)                */
/* ------------------------------------------------------------------ */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function home_path(string $role): string
{
    return 'views/' . $role . '/dashboard.php';
}

/** Blokir akses jika belum login -> redirect ke login.php */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    return $user;
}

/** Blokir akses jika role tidak sesuai. */
function require_role($roles): array
{
    $user = require_login();
    if (!in_array($user['role'], (array) $roles, true)) {
        flash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(home_path($user['role']));
    }
    return $user;
}

/* ------------------------------------------------------------------ */
/* Format & util tanggal                                               */
/* ------------------------------------------------------------------ */

const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI_ID  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

function tgl_indo(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $t = strtotime($date);
    return date('j', $t) . ' ' . BULAN_ID[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function hari_indo(string $date): string
{
    return HARI_ID[(int) date('w', strtotime($date))];
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Daftar tanggal hari sekolah (Senin-Jumat) dari $start s.d. $end (inklusif). */
function school_days(string $start, string $end): array
{
    $days = [];
    $period = new DatePeriod(new DateTime($start), new DateInterval('P1D'), (new DateTime($end))->modify('+1 day'));
    foreach ($period as $d) {
        if ((int) $d->format('N') <= 5) {
            $days[] = $d->format('Y-m-d');
        }
    }
    return $days;
}

/* ------------------------------------------------------------------ */
/* Tampilan: badge, pagination, menu                                   */
/* ------------------------------------------------------------------ */

function status_badge(string $status): string
{
    $labels = [
        'hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa',
        'pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak',
    ];
    $label = $labels[$status] ?? ucfirst($status);
    return '<span class="badge badge-' . e($status) . '">' . e($label) . '</span>';
}

function paginate(int $total, int $page, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages,
            'perPage' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function render_pagination(array $p, array $query = []): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination no-print" aria-label="Halaman">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $href = '?' . http_build_query(array_merge($query, ['page' => $i]));
        $cls  = $i === $p['page'] ? ' class="active"' : '';
        $html .= '<a' . $cls . ' href="' . e($href) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

function menu_items(string $role): array
{
    $menus = [
        'admin' => [
            ['dashboard', 'Dashboard',        'views/admin/dashboard.php'],
            ['users',     'Pengguna',         'views/admin/users.php'],
            ['tahun',     'Tahun Ajaran',     'views/admin/tahun_ajaran.php'],
            ['kelas',     'Kelas',            'views/admin/kelas.php'],
            ['jadwal',    'Jadwal Pelajaran', 'views/admin/jadwal.php'],
            ['izin',      'Persetujuan Izin', 'views/admin/izin.php'],
            ['rekap',     'Rekap Presensi',   'views/admin/rekap.php'],
        ],
        'wali' => [
            ['dashboard', 'Dashboard',        'views/wali/dashboard.php'],
            ['presensi',  'Input Presensi',   'views/wali/presensi.php'],
            ['izin',      'Persetujuan Izin', 'views/wali/izin.php'],
            ['rekap',     'Rekap Presensi',   'views/wali/rekap.php'],
        ],
        'siswa' => [
            ['dashboard', 'Dashboard',        'views/siswa/dashboard.php'],
            ['izin',      'Pengajuan Izin',   'views/siswa/izin.php'],
            ['riwayat',   'Riwayat Presensi', 'views/siswa/riwayat.php'],
            ['jadwal',    'Jadwal Pelajaran', 'views/siswa/jadwal.php'],
        ],
    ];
    return $menus[$role] ?? [];
}

function role_label(string $role): string
{
    return ['admin' => 'Admin / Kurikulum', 'wali' => 'Wali Kelas', 'siswa' => 'Siswa'][$role] ?? $role;
}

/** Hitung persentase kehadiran dari total baris presensi. */
function persen_hadir($hadir, $total): float
{
    return $total > 0 ? round(($hadir / $total) * 100, 1) : 0.0;
}
