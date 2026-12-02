<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('siswa');
$pageTitle  = 'Dashboard Siswa';
$activeMenu = 'dashboard';

$profil = db_one(
    'SELECT u.nama, k.nama_kelas, w.nama AS wali
     FROM users u
     LEFT JOIN kelas k ON k.id = u.kelas_id
     LEFT JOIN users w ON w.id = k.wali_id
     WHERE u.id = ?',
    'i',
    [$user['id']]
);

$awalBulan = date('Y-m-01');
$rekap = db_one(
    "SELECT COALESCE(SUM(status = 'hadir'), 0) AS hadir, COALESCE(SUM(status = 'izin'), 0) AS izin,
            COALESCE(SUM(status = 'sakit'), 0) AS sakit, COALESCE(SUM(status = 'alpa'), 0) AS alpa, COUNT(*) AS total
     FROM presensi WHERE siswa_id = ? AND tanggal >= ?",
    'is',
    [$user['id'], $awalBulan]
);
$persen = persen_hadir($rekap['hadir'], $rekap['total']);

$pending = (int) db_one("SELECT COUNT(*) AS c FROM pengajuan_izin WHERE siswa_id = ? AND status = 'pending'", 'i', [$user['id']])['c'];
$terakhir = db_all('SELECT tanggal, status, keterangan FROM presensi WHERE siswa_id = ? ORDER BY tanggal DESC LIMIT 5', 'i', [$user['id']]);

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <h2>Halo, <?= e($profil['nama']) ?></h2>
    <p class="muted">Kelas <?= e($profil['nama_kelas'] ?? '-') ?> &middot; Wali kelas: <?= e($profil['wali'] ?? '-') ?></p>
    <?php if (!$profil['nama_kelas']): ?>
        <div class="alert alert-warning">Akun Anda belum terdaftar pada kelas. Hubungi admin.</div>
    <?php endif; ?>
</section>

<div class="stat-grid">
    <div class="stat"><span>Kehadiran <?= e(BULAN_ID[(int) date('n')]) ?></span><strong><?= number_format($persen, 1, ',', '.') ?>%</strong></div>
    <div class="stat"><span>Hadir</span><strong><?= (int) $rekap['hadir'] ?></strong></div>
    <div class="stat"><span>Izin / Sakit</span><strong><?= (int) $rekap['izin'] + (int) $rekap['sakit'] ?></strong></div>
    <div class="stat <?= (int) $rekap['alpa'] > 0 ? 'stat-warn' : '' ?>"><span>Alpa</span><strong><?= (int) $rekap['alpa'] ?></strong></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Presensi Terakhir</h2>
        <?php if (!$terakhir): ?><p class="muted">Belum ada data presensi.</p><?php endif; ?>
        <ul class="list">
            <?php foreach ($terakhir as $t): ?>
                <li><?= e(hari_indo($t['tanggal']) . ', ' . tgl_indo($t['tanggal'])) ?> &mdash; <?= status_badge($t['status']) ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="btn btn-sm" href="<?= e(url('views/siswa/riwayat.php')) ?>">Lihat riwayat lengkap</a>
    </section>
    <section class="card">
        <h2>Pengajuan Izin / Sakit</h2>
        <p><?= $pending > 0 ? "Anda memiliki <strong>$pending</strong> pengajuan yang menunggu persetujuan." : 'Tidak ada pengajuan yang menunggu.' ?></p>
        <a class="btn btn-primary" href="<?= e(url('views/siswa/izin.php')) ?>">Ajukan Izin / Sakit</a>
    </section>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
