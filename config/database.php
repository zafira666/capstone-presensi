<?php
/**
 * Koneksi database (mysqli) + helper prepared statement.
 * Sesuaikan konstanta di bawah dengan environment XAMPP/Laragon Anda.
 */

const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'db_presensi';

/** Koneksi singleton. */
function db(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $ex) {
            error_log('Koneksi DB gagal: ' . $ex->getMessage());
            http_response_code(500);
            exit('Koneksi database gagal. Periksa pengaturan di config/database.php dan pastikan database.sql sudah diimpor.');
        }
    }

    return $conn;
}

/** Menjalankan prepared statement dan mengembalikan objek statement. */
function db_run(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

/** SELECT banyak baris. */
function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_run($sql, $types, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** SELECT satu baris (atau null). */
function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_all($sql, $types, $params);
    return $rows[0] ?? null;
}

/** INSERT / UPDATE / DELETE. Mengembalikan jumlah baris terpengaruh. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db_run($sql, $types, $params);
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function db_insert_id(): int
{
    return (int) db()->insert_id;
}
