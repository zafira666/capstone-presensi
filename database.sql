-- ============================================================
-- Capstone Project PAS - Pemrograman Web (XI PPLG)
-- Opsi C: Sistem Presensi & Pengajuan Izin/Sakit Siswa
-- Database: db_presensi  (MySQL / MariaDB)
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_presensi
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_presensi;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS presensi;
DROP TABLE IF EXISTS pengajuan_izin;
DROP TABLE IF EXISTS jadwal_pelajaran;
DROP TABLE IF EXISTS kelas;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS tahun_ajaran;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. tahun_ajaran
-- ------------------------------------------------------------
CREATE TABLE tahun_ajaran (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama      VARCHAR(20)  NOT NULL,                       -- contoh: 2026/2027
    semester  ENUM('Ganjil','Genap') NOT NULL,
    aktif     TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tahun_semester (nama, semester)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. users (admin/kurikulum, wali kelas, siswa)
-- ------------------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    username    VARCHAR(30)  NOT NULL,                     -- siswa: NIS
    password    VARCHAR(255) NOT NULL,                     -- hasil password_hash()
    role        ENUM('admin','wali','siswa') NOT NULL,
    kelas_id    INT UNSIGNED NULL,                         -- hanya untuk siswa
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username),
    KEY idx_role (role)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. kelas
-- ------------------------------------------------------------
CREATE TABLE kelas (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kelas       VARCHAR(30)  NOT NULL,
    tahun_ajaran_id  INT UNSIGNED NOT NULL,
    wali_id          INT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nama_tahun (nama_kelas, tahun_ajaran_id),
    CONSTRAINT fk_kelas_tahun FOREIGN KEY (tahun_ajaran_id)
        REFERENCES tahun_ajaran (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_kelas_wali FOREIGN KEY (wali_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

ALTER TABLE users
    ADD CONSTRAINT fk_users_kelas FOREIGN KEY (kelas_id)
        REFERENCES kelas (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 4. jadwal_pelajaran
-- ------------------------------------------------------------
CREATE TABLE jadwal_pelajaran (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kelas_id        INT UNSIGNED NOT NULL,
    hari            ENUM('Senin','Selasa','Rabu','Kamis','Jumat') NOT NULL,
    jam_mulai       TIME         NOT NULL,
    jam_selesai     TIME         NOT NULL,
    mata_pelajaran  VARCHAR(100) NOT NULL,
    guru_pengajar   VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_jadwal_kelas (kelas_id, hari),
    CONSTRAINT fk_jadwal_kelas FOREIGN KEY (kelas_id)
        REFERENCES kelas (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. pengajuan_izin (workflow izin/sakit + bukti foto + approval)
-- ------------------------------------------------------------
CREATE TABLE pengajuan_izin (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    siswa_id          INT UNSIGNED NOT NULL,
    jenis             ENUM('izin','sakit') NOT NULL,
    tanggal_mulai     DATE         NOT NULL,
    tanggal_selesai   DATE         NOT NULL,
    alasan            TEXT         NOT NULL,
    bukti_foto        VARCHAR(255) NULL,
    status            ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
    catatan_approver  VARCHAR(255) NULL,
    approved_by       INT UNSIGNED NULL,
    approved_at       DATETIME     NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_izin_siswa (siswa_id, status),
    KEY idx_izin_tanggal (tanggal_mulai, tanggal_selesai),
    CONSTRAINT fk_izin_siswa FOREIGN KEY (siswa_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_izin_approver FOREIGN KEY (approved_by)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. presensi (satu baris per siswa per tanggal)
-- ------------------------------------------------------------
CREATE TABLE presensi (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    siswa_id       INT UNSIGNED NOT NULL,
    kelas_id       INT UNSIGNED NOT NULL,
    tanggal        DATE         NOT NULL,
    status         ENUM('hadir','izin','sakit','alpa') NOT NULL,
    keterangan     VARCHAR(255) NULL,
    izin_id        INT UNSIGNED NULL,                      -- terisi otomatis jika berasal dari izin disetujui
    dicatat_oleh   INT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_siswa_tanggal (siswa_id, tanggal),
    KEY idx_presensi_kelas_tgl (kelas_id, tanggal),
    CONSTRAINT fk_presensi_siswa FOREIGN KEY (siswa_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_presensi_kelas FOREIGN KEY (kelas_id)
        REFERENCES kelas (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_presensi_izin FOREIGN KEY (izin_id)
        REFERENCES pengajuan_izin (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_presensi_pencatat FOREIGN KEY (dicatat_oleh)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DATA SAMPEL
-- Password akun demo:  admin -> admin123 | wali -> wali123 | siswa -> siswa123
-- ============================================================

INSERT INTO tahun_ajaran (id, nama, semester, aktif) VALUES
    (1, '2025/2026', 'Genap', 0),
    (2, '2026/2027', 'Ganjil', 1);

-- Admin & wali kelas dulu (kelas belum ada)
INSERT INTO users (id, nama, username, password, role, kelas_id) VALUES
    (1, 'Admin Kurikulum',        'admin', '$2y$10$KESGKo3y/Pybyg3tLco.WuPhjfYijzM14aOsfTRuJgFXyWsMmFpHq', 'admin', NULL),
    (2, 'Budi Santoso, S.Pd.',    'wali1', '$2y$10$haevPrfYbwQCKATkl7/Sg.mPQlLeZiiOfc7R6HrTKxisNXPAmJjIG',  'wali',  NULL),
    (3, 'Siti Rahmawati, S.Kom.', 'wali2', '$2y$10$haevPrfYbwQCKATkl7/Sg.mPQlLeZiiOfc7R6HrTKxisNXPAmJjIG',  'wali',  NULL);

INSERT INTO kelas (id, nama_kelas, tahun_ajaran_id, wali_id) VALUES
    (1, 'XI PPLG 1', 2, 2),
    (2, 'XI PPLG 2', 2, 3);

-- Siswa (username = NIS)
INSERT INTO users (id, nama, username, password, role, kelas_id) VALUES
    (4,  'Ahmad Fauzi',       '2627001', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 1),
    (5,  'Dewi Lestari',      '2627002', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 1),
    (6,  'Rizky Pratama',     '2627003', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 1),
    (7,  'Nabila Putri',      '2627004', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 1),
    (8,  'Fajar Ramadhan',    '2627005', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 2),
    (9,  'Salsabila Azzahra', '2627006', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 2),
    (10, 'Dimas Aditya',      '2627007', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 2),
    (11, 'Putri Ayu',         '2627008', '$2y$10$JmJQDNztotkgOnqeb01s/OPyay4r4EAlzWfLyip1cfE.CqkcA0lYW', 'siswa', 2);

INSERT INTO jadwal_pelajaran (kelas_id, hari, jam_mulai, jam_selesai, mata_pelajaran, guru_pengajar) VALUES
    (1, 'Senin',  '07:00:00', '09:15:00', 'Pemrograman Web',        'Budi Santoso, S.Pd.'),
    (1, 'Senin',  '09:30:00', '11:45:00', 'Basis Data',             'Rina Marlina, S.Kom.'),
    (1, 'Selasa', '07:00:00', '09:15:00', 'Pemrograman Berorientasi Objek', 'Hendra Wijaya, S.T.'),
    (1, 'Rabu',   '07:00:00', '08:30:00', 'Bahasa Indonesia',       'Lilis Suryani, S.Pd.'),
    (1, 'Kamis',  '07:00:00', '09:15:00', 'Pemrograman Web',        'Budi Santoso, S.Pd.'),
    (1, 'Jumat',  '07:00:00', '08:30:00', 'Pendidikan Agama',       'Ahmad Zaki, S.Ag.'),
    (2, 'Senin',  '07:00:00', '09:15:00', 'Basis Data',             'Rina Marlina, S.Kom.'),
    (2, 'Selasa', '07:00:00', '09:15:00', 'Pemrograman Web',        'Siti Rahmawati, S.Kom.'),
    (2, 'Rabu',   '09:30:00', '11:45:00', 'Matematika',             'Dedi Kurniawan, S.Pd.'),
    (2, 'Kamis',  '07:00:00', '09:15:00', 'Pemrograman Berorientasi Objek', 'Hendra Wijaya, S.T.');

-- Pengajuan izin/sakit (bukti_foto dikosongkan pada data sampel)
INSERT INTO pengajuan_izin
    (id, siswa_id, jenis, tanggal_mulai, tanggal_selesai, alasan, bukti_foto, status, catatan_approver, approved_by, approved_at) VALUES
    (1, 4, 'sakit', '2026-10-13', '2026-10-14', 'Demam tinggi dan disarankan istirahat oleh dokter.', NULL, 'disetujui', 'Semoga lekas sembuh.', 2, '2026-10-13 07:20:00'),
    (2, 5, 'izin',  '2026-10-16', '2026-10-16', 'Menghadiri acara pernikahan saudara di luar kota.',    NULL, 'pending',   NULL, NULL, NULL),
    (3, 8, 'sakit', '2026-10-15', '2026-10-15', 'Sakit perut, belum ada surat dokter.',               NULL, 'ditolak',   'Lampirkan surat dokter lalu ajukan kembali.', 3, '2026-10-15 07:10:00'),
    (4, 9, 'izin',  '2026-10-19', '2026-10-20', 'Mengikuti lomba LKS tingkat kota mewakili sekolah.',  NULL, 'pending',   NULL, NULL, NULL);

-- Presensi 12-14 Oktober 2026 (Senin-Rabu): semua hadir sebagai dasar
INSERT INTO presensi (siswa_id, kelas_id, tanggal, status, dicatat_oleh)
SELECT u.id, u.kelas_id, d.tgl, 'hadir', k.wali_id
FROM users u
INNER JOIN kelas k ON k.id = u.kelas_id
CROSS JOIN (SELECT '2026-10-12' AS tgl UNION SELECT '2026-10-13' UNION SELECT '2026-10-14') d
WHERE u.role = 'siswa';

-- Pengecualian
UPDATE presensi SET status = 'alpa', keterangan = 'Tanpa keterangan'
    WHERE siswa_id = 5 AND tanggal = '2026-10-12';
UPDATE presensi SET status = 'izin', keterangan = 'Izin lisan melalui orang tua'
    WHERE siswa_id = 6 AND tanggal = '2026-10-12';
UPDATE presensi SET status = 'sakit', izin_id = 1, keterangan = 'Berdasarkan pengajuan #1'
    WHERE siswa_id = 4 AND tanggal IN ('2026-10-13', '2026-10-14');
UPDATE presensi SET status = 'alpa', keterangan = 'Tanpa keterangan'
    WHERE siswa_id = 10 AND tanggal = '2026-10-14';
