<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('wali');
$pageTitle  = 'Dashboard Wali Kelas';
$activeMenu = 'dashboard';

$kelas = db_all(
    "SELECT k.id, k.nama_kelas, COUNT(s.id) AS jml_siswa
     FROM kelas k
     LEFT JOIN users s ON s.kelas_id = k.id AND s.role = 'siswa'
     WHERE k.wali_id = ?
     GROUP BY k.id, k.nama_kelas
     ORDER BY k.nama_kelas",
    'i',
    [$user['id']]
);

$pending = (int) db_one(
    "SELECT COUNT(*) AS c
     FROM pengajuan_izin i
     INNER JOIN users u ON u.id = i.siswa_id
     INNER JOIN kelas k ON k.id = u.kelas_id
     WHERE k.wali_id = ? AND i.status = 'pending'",
    'i',
    [$user['id']]
)['c'];

$hariIni = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
foreach (db_all(
    'SELECT p.status, COUNT(*) AS c
     FROM presensi p
     INNER JOIN kelas k ON k.id = p.kelas_id
     WHERE k.wali_id = ? AND p.tanggal = CURDATE()
     GROUP BY p.status',
    'i',
    [$user['id']]
) as $r) {
    $hariIni[$r['status']] = (int) $r['c'];
}

include __DIR__ . '/../layout/header.php';
?>
<div class="stat-grid">
    <div class="stat"><span>Kelas Diampu</span><strong><?= count($kelas) ?></strong></div>
    <div class="stat"><span>Total Siswa</span><strong><?= array_sum(array_column($kelas, 'jml_siswa')) ?></strong></div>
    <div class="stat stat-warn"><span>Izin Menunggu</span><strong><?= $pending ?></strong></div>
    <div class="stat"><span>Hadir Hari Ini</span><strong><?= $hariIni['hadir'] ?></strong></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Kelas Saya</h2>
        <?php if (!$kelas): ?>
            <p class="muted">Anda belum ditetapkan sebagai wali kelas. Hubungi admin.</p>
        <?php endif; ?>
        <ul class="list">
            <?php foreach ($kelas as $k): ?>
                <li>
                    <strong><?= e($k['nama_kelas']) ?></strong> &middot; <?= (int) $k['jml_siswa'] ?> siswa<br>
                    <a class="btn btn-sm" href="<?= e(url('views/wali/presensi.php?kelas_id=' . $k['id'])) ?>">Input Presensi</a>
                    <a class="btn btn-sm" href="<?= e(url('views/wali/rekap.php?kelas_id=' . $k['id'])) ?>">Rekap</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="card">
        <h2>Presensi Hari Ini</h2>
        <div class="chips">
            <?php foreach ($hariIni as $st => $n): ?>
                <div class="chip"><?= status_badge($st) ?> <strong><?= $n ?></strong></div>
            <?php endforeach; ?>
        </div>
        <?php if ($pending > 0): ?>
            <p><a class="btn btn-primary" href="<?= e(url('views/wali/izin.php')) ?>">Tinjau <?= $pending ?> pengajuan izin</a></p>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
