<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('siswa');
$pageTitle  = 'Jadwal Pelajaran';
$activeMenu = 'jadwal';

$rows = db_all(
    "SELECT j.hari, j.jam_mulai, j.jam_selesai, j.mata_pelajaran, j.guru_pengajar
     FROM jadwal_pelajaran j
     INNER JOIN users u ON u.kelas_id = j.kelas_id
     WHERE u.id = ?
     ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat'), j.jam_mulai",
    'i',
    [$user['id']]
);
$perHari = [];
foreach ($rows as $r) {
    $perHari[$r['hari']][] = $r;
}
$hariIni = hari_indo(date('Y-m-d'));

include __DIR__ . '/../layout/header.php';
?>
<?php if (!$perHari): ?>
    <div class="alert alert-info">Jadwal pelajaran kelas Anda belum tersedia.</div>
<?php endif; ?>
<div class="grid-2">
    <?php foreach ($perHari as $hari => $list): ?>
        <section class="card <?= $hari === $hariIni ? 'card-today' : '' ?>">
            <h2><?= e($hari) ?> <?= $hari === $hariIni ? '<span class="badge badge-hadir">Hari ini</span>' : '' ?></h2>
            <ul class="list">
                <?php foreach ($list as $j): ?>
                    <li>
                        <strong><?= e(substr($j['jam_mulai'], 0, 5) . ' - ' . substr($j['jam_selesai'], 0, 5)) ?></strong>
                        &middot; <?= e($j['mata_pelajaran']) ?><br><small class="muted"><?= e($j['guru_pengajar']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
