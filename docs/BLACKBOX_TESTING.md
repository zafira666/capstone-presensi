# Lembar Pengujian Blackbox — SiPresensi

Isi kolom **Hasil Aktual** dan **Status** (Pass/Fail) setelah menjalankan setiap skenario. Empat baris pertama sesuai sampling pada jobsheet.

| No | Modul / Fitur | Skenario & Input | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|---|---|
| 1 | Autentikasi Login | Input password salah pada form login | Sistem menolak & menampilkan alert kesalahan login | | [ Pass / Fail ] |
| 2 | Validasi Client (JS) | Klik "Simpan" pada form input yang belum diisi | JS menahan submit & fokus pada kolom kosong | | [ Pass / Fail ] |
| 3 | Logic Bisnis | Ajukan izin pada rentang tanggal yang sudah ada pengajuan pending/disetujui | Sistem menolak & memberi notifikasi validasi | | [ Pass / Fail ] |
| 4 | Session Security | Akses `views/admin/users.php` tanpa login | Sistem memblokir & redirect ke `login.php` | | [ Pass / Fail ] |
| 5 | Login | Username/password benar (admin / admin123) | Masuk ke dashboard sesuai role | | [ Pass / Fail ] |
| 6 | Otorisasi Role | Login sebagai siswa, buka `views/admin/dashboard.php` via URL | Diblokir & dialihkan ke dashboard siswa | | [ Pass / Fail ] |
| 7 | CRUD Pengguna | Tambah user dengan username yang sudah ada | Ditolak: "Username sudah dipakai" | | [ Pass / Fail ] |
| 8 | CRUD Pengguna | Admin menghapus akunnya sendiri | Ditolak dengan pesan peringatan | | [ Pass / Fail ] |
| 9 | Live Search | Ketik "fauzi" pada pencarian pengguna | Tabel terfilter tanpa reload halaman | | [ Pass / Fail ] |
| 10 | Upload Bukti | Unggah file `.pdf`/`.php` atau > 2 MB pada form izin | Ditolak (JS & server) | | [ Pass / Fail ] |
| 11 | Upload Bukti | Siswa A membuka `actions/bukti.php?id=` milik siswa B | 404 / tidak ditampilkan | | [ Pass / Fail ] |
| 12 | Form Izin | Tanggal selesai lebih kecil dari tanggal mulai | JS menahan submit + pesan error | | [ Pass / Fail ] |
| 13 | Approval | Wali menolak izin tanpa catatan | Ditolak: catatan wajib | | [ Pass / Fail ] |
| 14 | Approval + Integritas | Wali menyetujui izin 2 hari | Presensi 2 hari tercatat otomatis izin/sakit & terkunci di form presensi | | [ Pass / Fail ] |
| 15 | Approval Lintas Kelas | Wali kelas 1 mencoba memproses izin siswa kelas 2 (POST manual) | Ditolak | | [ Pass / Fail ] |
| 16 | Presensi Harian | Input presensi untuk hari Sabtu / tanggal besok | Ditolak / form dinonaktifkan | | [ Pass / Fail ] |
| 17 | Presensi Harian | Simpan ulang presensi tanggal yang sama | Data diperbarui (tidak duplikat) | | [ Pass / Fail ] |
| 18 | Rekap | Filter tanggal akhir < tanggal awal | JS menahan submit / periode disesuaikan | | [ Pass / Fail ] |
| 19 | Rekap | Cetak laporan (tombol Cetak) | Tampilan cetak tanpa sidebar, ada kop & tanda tangan | | [ Pass / Fail ] |
| 20 | CSRF | Kirim POST ke `actions/*.php` tanpa token | HTTP 419, proses ditolak | | [ Pass / Fail ] |
