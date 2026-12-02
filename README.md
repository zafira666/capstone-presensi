# SiPresensi — Sistem Presensi & Pengajuan Izin/Sakit Siswa

Capstone Project PAS · Pemrograman Web · XI PPLG · **Opsi C (Attendance & Workflow)**
Stack: HTML5, CSS3, JavaScript native (AJAX/fetch), PHP native (mysqli), MySQL/MariaDB.

## Cara Menjalankan (XAMPP / Laragon)

1. Salin folder `capstone_presensi` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin → **Import** → pilih `database.sql` (otomatis membuat database `db_presensi` + data sampel).
3. Cek `config/database.php` (default: user `root`, password kosong).
4. Jika nama folder bukan `capstone_presensi`, ubah `BASE_URL` di `config/app.php`.
5. Pastikan folder `uploads/` bisa ditulis oleh web server.
6. Buka `http://localhost/capstone_presensi/` — butuh **PHP 7.4+** dengan ekstensi `mysqli`, `fileinfo`, `mbstring` (aktif di XAMPP default).

## Akun Demo

| Role | Username | Password |
|---|---|---|
| Admin / Kurikulum (juga bertindak sebagai piket) | `admin` | `admin123` |
| Wali Kelas XI PPLG 1 | `wali1` | `wali123` |
| Wali Kelas XI PPLG 2 | `wali2` | `wali123` |
| Siswa (NIS 2627001 – 2627008) | `2627001` | `siswa123` |

## Fitur per Role

- **Admin/Kurikulum**: CRUD pengguna (dengan pagination, live search AJAX, modal), tahun ajaran, kelas, jadwal pelajaran; persetujuan izin sebagai piket; rekap presensi & cetak.
- **Wali Kelas**: input presensi harian per kelas, setujui/tolak izin siswa (lihat foto bukti), rekap persentase kehadiran per periode + cetak.
- **Siswa**: ajukan izin/sakit (upload foto bukti, kalkulasi otomatis lama izin), pantau status, batalkan pengajuan pending, riwayat presensi, jadwal pelajaran.

## Logika Bisnis Utama

- Izin **disetujui** → presensi hari sekolah (Senin–Jumat) pada rentang tanggal otomatis tercatat `izin`/`sakit` (dalam satu transaksi DB, `ON DUPLICATE KEY UPDATE`).
- Presensi hasil izin **terkunci** pada form input wali kelas agar tidak tertimpa.
- Validasi: tidak boleh tumpang tindih dengan pengajuan pending/disetujui, maksimal 14 hari sekolah, tidak lebih dari 7 hari ke belakang, alasan minimal 10 karakter, penolakan wajib disertai catatan.
- Presensi tidak bisa diisi untuk tanggal masa depan atau akhir pekan.

## Keamanan yang Diterapkan

- `password_hash()` / `password_verify()`, `session_regenerate_id()` saat login.
- Session guard per halaman (`require_role()`), akses tanpa login → redirect `login.php`.
- Prepared statement di semua query (anti SQL injection), `htmlspecialchars` di semua output (anti XSS).
- Token CSRF di semua form POST.
- Upload bukti: cek ukuran (≤ 2 MB), MIME asli via `finfo`, `getimagesize`, nama file acak; folder `uploads/` diblokir `.htaccess` dan file hanya disajikan lewat `actions/bukti.php` dengan pengecekan hak akses.

## Struktur Folder

```
capstone_presensi/
├── config/      app.php (bootstrap, helper, auth) · database.php (koneksi) · queries.php
├── actions/     proses form & endpoint AJAX (login, CRUD, izin, presensi, search)
├── views/       layout/ · partials/ · admin/ · wali/ · siswa/
├── assets/      css/style.css · js/app.js
├── uploads/     foto bukti (tidak bisa diakses langsung)
├── docs/        PERANCANGAN.md (SRS, ERD, flowchart) · BLACKBOX_TESTING.md
├── database.sql login.php index.php
```

## Dokumen Pendukung

- `docs/PERANCANGAN.md` — SRS sederhana, daftar fitur per role, ERD + kamus data, flowchart (format Mermaid, bisa dirender di GitHub/mermaid.live).
- `docs/BLACKBOX_TESTING.md` — lembar pengujian siap diisi (kolom Pass/Fail).
