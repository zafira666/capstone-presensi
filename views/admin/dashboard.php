<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Dashboard Admin';
$activeMenu = 'dashboard';

$totalSiswa   = (int) db_one("SELECT COUNT(*) AS c FROM users WHERE role = 'siswa'")['c'];
$totalWali    = (int) db_one("SELECT COUNT(*) AS c FROM users WHERE role = 'wali'")['c'];
$totalKelas   = (int) db_one('SELECT COUNT(*) AS c FROM kelas')['c'];
$totalPending = (int) db_one("SELECT COUNT(*) AS c FROM pengajuan_izin WHERE status = 'pending'")['c'];
$tahunAktif   = db_one('SELECT nama, semester FROM tahun_ajaran WHERE aktif = 1 LIMIT 1');

$hariIni = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
foreach (db_all('SELECT status, COUNT(*) AS c FROM presensi WHERE tanggal = CURDATE() GROUP BY status') as $r) {
    $hariIni[$r['status']] = (int) $r['c'];
}

$pending = db_all(
    "SELECT i.id, i.jenis, i.tanggal_mulai, i.tanggal_selesai, u.nama, k.nama_kelas
     FROM pengajuan_izin i
     INNER JOIN users u ON u.id = i.siswa_id
     INNER JOIN kelas k ON k.id = u.kelas_id
     WHERE i.status = 'pending'
     ORDER BY i.created_at DESC LIMIT 5"
);

include __DIR__ . '/../layout/header.php';
?>
<div class="stat-grid">
    <div class="stat"><span>Total Siswa</span><strong><?= $totalSiswa ?></strong></div>
    <div class="stat"><span>Wali Kelas</span><strong><?= $totalWali ?></strong></div>
    <div class="stat"><span>Jumlah Kelas</span><strong><?= $totalKelas ?></strong></div>
    <div class="stat stat-warn"><span>Izin Menunggu</span><strong><?= $totalPending ?></strong></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Presensi Hari Ini</h2>
        <p class="muted">
            <?= e(tgl_indo(date('Y-m-d'))) ?>
            <?php if ($tahunAktif): ?> &middot; T.A. <?= e($tahunAktif['nama'] . ' ' . $tahunAktif['semester']) ?><?php endif; ?>
        </p>
        <div class="chips">
            <?php foreach ($hariIni as $st => $n): ?>
                <div class="chip"><?= status_badge($st) ?> <strong><?= $n ?></strong></div>
            <?php endforeach; ?>
        </div>
        <?php if (array_sum($hariIni) === 0): ?>
            <p class="muted">Belum ada presensi yang diinput hari ini.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Pengajuan Terbaru (Menunggu)</h2>
        <?php if (!$pending): ?>
            <p class="muted">Tidak ada pengajuan yang menunggu.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($pending as $p): ?>
                    <li>
                        <strong><?= e($p['nama']) ?></strong> <small>(<?= e($p['nama_kelas']) ?>)</small><br>
                        <?= status_badge($p['jenis']) ?>
                        <?= e(tgl_indo($p['tanggal_mulai'])) ?><?= $p['tanggal_mulai'] !== $p['tanggal_selesai'] ? ' - ' . e(tgl_indo($p['tanggal_selesai'])) : '' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a class="btn btn-sm" href="<?= e(url('views/admin/izin.php')) ?>">Lihat semua</a>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
