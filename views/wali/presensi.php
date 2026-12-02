<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('wali');
$pageTitle  = 'Input Presensi Harian';
$activeMenu = 'presensi';

$kelasList = wali_kelas($user['id']);
$kelasIds  = array_map('intval', array_column($kelasList, 'id'));
$kelasId   = (int) ($_GET['kelas_id'] ?? ($kelasIds[0] ?? 0));
if (!in_array($kelasId, $kelasIds, true)) {
    $kelasId = $kelasIds[0] ?? 0;
}

$tanggal = valid_date($_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
$isWeekend = (int) date('N', strtotime($tanggal)) > 5;
$isFuture  = $tanggal > date('Y-m-d');

$siswa = $kelasId ? db_all(
    "SELECT u.id, u.nama, u.username, p.status, p.keterangan, p.izin_id
     FROM users u
     LEFT JOIN presensi p ON p.siswa_id = u.id AND p.tanggal = ?
     WHERE u.role = 'siswa' AND u.kelas_id = ?
     ORDER BY u.nama",
    'si',
    [$tanggal, $kelasId]
) : [];

$labels = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

include __DIR__ . '/../layout/header.php';
?>
<?php if (!$kelasList): ?>
    <div class="alert alert-warning">Anda belum ditetapkan sebagai wali kelas. Hubungi admin.</div>
<?php else: ?>
<section class="card">
    <form method="get" class="filter-bar wide">
        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas_id" data-autosubmit>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $k['id'] === $kelasId ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= e($tanggal) ?>" max="<?= date('Y-m-d') ?>" data-autosubmit>
        </div>
        <div class="form-actions"><span class="muted"><?= e(hari_indo($tanggal) . ', ' . tgl_indo($tanggal)) ?></span></div>
    </form>
</section>

<?php if ($isWeekend || $isFuture): ?>
    <div class="alert alert-warning">
        <?= $isFuture ? 'Tanggal ini belum terjadi.' : 'Tanggal ini jatuh pada akhir pekan (bukan hari sekolah).' ?> Pilih tanggal lain untuk menginput presensi.
    </div>
<?php else: ?>
<section class="card">
    <form method="post" action="<?= e(url('actions/presensi_save.php')) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="kelas_id" value="<?= $kelasId ?>">
        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">

        <div class="card-head">
            <h2>Daftar Siswa (<?= count($siswa) ?>)</h2>
            <button type="button" class="btn" data-set-all="hadir">Tandai semua Hadir</button>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No</th><th>Nama</th><th>NIS</th><th>Status Kehadiran</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php foreach ($siswa as $i => $s):
                    $locked  = $s['izin_id'] !== null;
                    $current = $s['status'] ?? 'hadir'; ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($s['nama']) ?></td>
                        <td><?= e($s['username']) ?></td>
                        <td>
                            <?php if ($locked): ?>
                                <?= status_badge($s['status']) ?> <small class="muted">(otomatis dari izin yang disetujui)</small>
                            <?php else: ?>
                                <div class="seg">
                                    <?php foreach ($labels as $val => $lbl): ?>
                                        <label class="seg-<?= $val ?>">
                                            <input type="radio" name="status[<?= (int) $s['id'] ?>]" value="<?= $val ?>" <?= $current === $val ? 'checked' : '' ?>>
                                            <span><?= $lbl ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($locked): ?>
                                <small class="muted"><?= e($s['keterangan']) ?></small>
                            <?php else: ?>
                                <input type="text" name="ket[<?= (int) $s['id'] ?>]" value="<?= e($s['keterangan'] ?? '') ?>" maxlength="255" placeholder="opsional">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$siswa): ?><tr><td colspan="5" class="empty">Belum ada siswa pada kelas ini.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($siswa): ?>
            <div class="form-actions end"><button type="submit" class="btn btn-primary">Simpan Presensi</button></div>
        <?php endif; ?>
    </form>
</section>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
