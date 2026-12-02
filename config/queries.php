<?php
/**
 * Query SQL yang dipakai di banyak halaman (INNER JOIN, GROUP BY, WHERE).
 * Dipisahkan agar view tetap bersih (clean code).
 */

/* ---------------------------- Pengguna ---------------------------- */

function users_where(array $f): array
{
    $where = ['1=1'];
    $types = '';
    $params = [];

    if (($f['q'] ?? '') !== '') {
        $where[] = '(u.nama LIKE ? OR u.username LIKE ?)';
        $like = '%' . $f['q'] . '%';
        $types .= 'ss';
        array_push($params, $like, $like);
    }
    if (($f['role'] ?? '') !== '') {
        $where[] = 'u.role = ?';
        $types .= 's';
        $params[] = $f['role'];
    }
    return [implode(' AND ', $where), $types, $params];
}

function count_users(array $f): int
{
    [$where, $types, $params] = users_where($f);
    $row = db_one("SELECT COUNT(*) AS c FROM users u WHERE $where", $types, $params);
    return (int) $row['c'];
}

function list_users(array $f, int $limit, int $offset): array
{
    [$where, $types, $params] = users_where($f);
    $sql = "SELECT u.*, k.nama_kelas
            FROM users u
            LEFT JOIN kelas k ON k.id = u.kelas_id
            WHERE $where
            ORDER BY FIELD(u.role,'admin','wali','siswa'), u.nama
            LIMIT ? OFFSET ?";
    $types .= 'ii';
    array_push($params, $limit, $offset);
    return db_all($sql, $types, $params);
}

/* ------------------------------ Master ---------------------------- */

function all_kelas(): array
{
    return db_all(
        "SELECT k.id, k.nama_kelas, t.nama AS tahun, t.semester
         FROM kelas k
         INNER JOIN tahun_ajaran t ON t.id = k.tahun_ajaran_id
         ORDER BY t.aktif DESC, k.nama_kelas"
    );
}

function wali_kelas(int $waliId): array
{
    return db_all(
        "SELECT id, nama_kelas FROM kelas WHERE wali_id = ? ORDER BY nama_kelas",
        'i',
        [$waliId]
    );
}

/* ----------------------------- Presensi --------------------------- */

/** Rekap kehadiran per siswa pada satu kelas dalam rentang tanggal. */
function rekap_kelas(int $kelasId, string $dari, string $sampai): array
{
    return db_all(
        "SELECT u.id, u.nama, u.username,
                COALESCE(SUM(p.status = 'hadir'), 0) AS hadir,
                COALESCE(SUM(p.status = 'izin'),  0) AS izin,
                COALESCE(SUM(p.status = 'sakit'), 0) AS sakit,
                COALESCE(SUM(p.status = 'alpa'),  0) AS alpa,
                COUNT(p.id) AS total
         FROM users u
         INNER JOIN kelas k ON k.id = u.kelas_id
         LEFT JOIN presensi p ON p.siswa_id = u.id AND p.tanggal BETWEEN ? AND ?
         WHERE u.role = 'siswa' AND u.kelas_id = ?
         GROUP BY u.id, u.nama, u.username
         ORDER BY u.nama",
        'ssi',
        [$dari, $sampai, $kelasId]
    );
}

/** Pengajuan izin/sakit pada satu kelas yang beririsan dengan rentang tanggal. */
function izin_kelas_periode(int $kelasId, string $dari, string $sampai): array
{
    return db_all(
        "SELECT i.*, u.nama, u.username
         FROM pengajuan_izin i
         INNER JOIN users u ON u.id = i.siswa_id
         WHERE u.kelas_id = ? AND i.tanggal_mulai <= ? AND i.tanggal_selesai >= ?
         ORDER BY i.tanggal_mulai, u.nama",
        'iss',
        [$kelasId, $sampai, $dari]
    );
}

/* ------------------------------- Izin ----------------------------- */

/** Daftar pengajuan untuk ditinjau. Wali hanya melihat kelasnya, admin (piket) semua. */
function izin_for_review(array $user, string $status): array
{
    $where = ['1=1'];
    $types = '';
    $params = [];

    if ($user['role'] === 'wali') {
        $where[] = 'k.wali_id = ?';
        $types .= 'i';
        $params[] = $user['id'];
    }
    if ($status !== '') {
        $where[] = 'i.status = ?';
        $types .= 's';
        $params[] = $status;
    }

    $sql = "SELECT i.*, u.nama, u.username, k.nama_kelas, a.nama AS approver
            FROM pengajuan_izin i
            INNER JOIN users u ON u.id = i.siswa_id
            INNER JOIN kelas k ON k.id = u.kelas_id
            LEFT JOIN users a ON a.id = i.approved_by
            WHERE " . implode(' AND ', $where) . "
            ORDER BY i.status = 'pending' DESC, i.created_at DESC";
    return db_all($sql, $types, $params);
}
