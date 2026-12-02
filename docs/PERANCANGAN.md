# Dokumen Perancangan — SiPresensi (Opsi C)

## 1. SRS Sederhana

**Latar belakang.** Rekap kehadiran harian memakan waktu jam pelajaran, dan surat izin/sakit fisik sering tercecer sehingga rekap bulanan tidak valid.

**Tujuan.** Menyediakan aplikasi web untuk presensi harian, pengajuan izin/sakit dengan bukti foto, persetujuan oleh wali kelas/piket, dan rekap persentase kehadiran.

**Ruang lingkup.** Presensi harian per kelas (bukan per jam pelajaran), 3 role, satu sekolah.

### Aktor & fitur

| Aktor | Fitur |
|---|---|
| Admin/Kurikulum | Kelola user, tahun ajaran, kelas, jadwal; persetujuan izin (piket); rekap & cetak |
| Wali Kelas | Input presensi harian; setujui/tolak izin; rekap & cetak kelas |
| Siswa | Ajukan izin/sakit + upload bukti; lihat status; riwayat presensi; jadwal |

### Kebutuhan non-fungsional
Responsif (desktop & mobile), password ter-hash, akses halaman dibatasi per role, data konsisten (FK + transaksi).

## 2. ERD

```mermaid
erDiagram
    tahun_ajaran ||--o{ kelas : memiliki
    users ||--o{ kelas : "wali dari"
    kelas ||--o{ users : "anggota (siswa)"
    kelas ||--o{ jadwal_pelajaran : memiliki
    users ||--o{ pengajuan_izin : mengajukan
    users ||--o{ pengajuan_izin : menyetujui
    users ||--o{ presensi : "dicatat untuk"
    kelas ||--o{ presensi : memiliki
    pengajuan_izin ||--o{ presensi : "menghasilkan"
```

## 3. Kamus Data

**tahun_ajaran** — `id` PK · `nama` (2026/2027) · `semester` (Ganjil/Genap) · `aktif` (0/1)

**users** — `id` PK · `nama` · `username` UNIQUE (siswa: NIS) · `password` (hash) · `role` (admin/wali/siswa) · `kelas_id` FK→kelas (siswa) · `created_at`

**kelas** — `id` PK · `nama_kelas` · `tahun_ajaran_id` FK→tahun_ajaran · `wali_id` FK→users

**jadwal_pelajaran** — `id` PK · `kelas_id` FK→kelas · `hari` · `jam_mulai` · `jam_selesai` · `mata_pelajaran` · `guru_pengajar`

**pengajuan_izin** — `id` PK · `siswa_id` FK→users · `jenis` (izin/sakit) · `tanggal_mulai` · `tanggal_selesai` · `alasan` · `bukti_foto` · `status` (pending/disetujui/ditolak) · `catatan_approver` · `approved_by` FK→users · `approved_at` · `created_at`

**presensi** — `id` PK · `siswa_id` FK→users · `kelas_id` FK→kelas · `tanggal` · `status` (hadir/izin/sakit/alpa) · `keterangan` · `izin_id` FK→pengajuan_izin (nullable) · `dicatat_oleh` FK→users · UNIQUE(`siswa_id`,`tanggal`)

## 4. Flowchart

### Alur login & session guard
```mermaid
flowchart TD
    A[Buka halaman] --> B{Session login ada?}
    B -- Tidak --> L[Redirect login.php]
    B -- Ya --> C{Role sesuai halaman?}
    C -- Tidak --> D[Redirect dashboard role sendiri + pesan]
    C -- Ya --> E[Tampilkan halaman]
    L --> F[Input username & password]
    F --> G{JS: kolom kosong?}
    G -- Ya --> F
    G -- Tidak --> H{password_verify OK?}
    H -- Tidak --> I[Alert login gagal] --> F
    H -- Ya --> J[Buat session baru] --> E
```

### Alur pengajuan izin/sakit
```mermaid
flowchart TD
    S[Siswa isi form + upload bukti] --> V{Validasi JS & server}
    V -- Gagal --> S
    V -- OK --> P[Simpan status pending]
    P --> W[Wali/piket meninjau]
    W --> D{Keputusan}
    D -- Tolak + catatan --> R[Status ditolak]
    D -- Setujui --> T[Transaksi: status disetujui + isi presensi izin/sakit tiap hari sekolah]
    T --> Rekap[Muncul di rekap presensi]
```

## 5. Wireframe UI (ringkas)

```
+---------+------------------------------------------+
| Sidebar | Topbar: Judul halaman        Tanggal      |
| - Menu  +------------------------------------------+
| - Menu  | [Kartu statistik x4]                      |
| - ...   | [Tabel / Form / Filter]                   |
| User    |                                           |
| Logout  | Modal popup untuk tambah/ubah/tinjau      |
+---------+------------------------------------------+
Login: kartu di tengah (logo, username, password, tombol Masuk)
Mobile: sidebar menjadi menu geser (tombol ☰)
```
