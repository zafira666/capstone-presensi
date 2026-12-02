<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('siswa');
$pageTitle  = 'Riwayat Presensi';
$activeMenu = 'riwayat';

$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$awal  = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));

$rows = db_all(
    'SELECT tanggal, status, keterangan FROM presensi WHERE siswa_id = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal DESC',
    'iss',
    [$user['id'], $awal, $akhir]
);
$count = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
foreach ($rows as $r) {
    $count[$r['status']]++;
}
$persen = persen_hadir($count['hadir'], count($rows));

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <form method="get" class="filter-bar">
        <label for="bulan" class="inline-label">Bulan</label>
        <input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>" data-autosubmit>
    </form>
    <div class="chips">
        <?php foreach ($count as $st => $n): ?>
            <div class="chip"><?= status_badge($st) ?> <strong><?= $n ?></strong></div>
        <?php endforeach; ?>
        <div class="chip">Kehadiran <strong><?= number_format($persen, 1, ',', '.') ?>%</strong></div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Hari</th><th>Status</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(tgl_indo($r['tanggal'])) ?></td>
                    <td><?= e(hari_indo($r['tanggal'])) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><?= e($r['keterangan'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="empty">Tidak ada data presensi pada bulan ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../layout/footer.php'; ?>
