<?php
/**
 * Modul rekap presensi + cetak laporan (Print CSS).
 * Butuh dari pemanggil: $user, $kelasOptions (array berisi id & nama_kelas).
 */
$optionIds = array_map('intval', array_column($kelasOptions, 'id'));
$kelasId   = (int) ($_GET['kelas_id'] ?? ($optionIds[0] ?? 0));
if (!in_array($kelasId, $optionIds, true)) {
    $kelasId = $optionIds[0] ?? 0;
}

$dari   = valid_date($_GET['dari'] ?? '')   ? $_GET['dari']   : date('Y-m-01');
$sampai = valid_date($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
$rangeError = false;
if ($sampai < $dari) {
    $rangeError = true;
    $sampai = $dari;
}

$kelasInfo = $kelasId ? db_one(
    'SELECT k.nama_kelas, t.nama AS tahun, t.semester, w.nama AS wali
     FROM kelas k
     INNER JOIN tahun_ajaran t ON t.id = k.tahun_ajaran_id
     LEFT JOIN users w ON w.id = k.wali_id
     WHERE k.id = ?',
    'i',
    [$kelasId]
) : null;

$rekap = $kelasId ? rekap_kelas($kelasId, $dari, $sampai) : [];
$izinList = $kelasId ? izin_kelas_periode($kelasId, $dari, $sampai) : [];
$sum = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'total' => 0];
foreach ($rekap as $r) {
    foreach ($sum as $k => $_) {
        $sum[$k] += (int) $r[$k];
    }
}
?>
<?php if (!$kelasOptions): ?>
    <div class="alert alert-warning">Belum ada kelas yang dapat ditampilkan.</div>
<?php else: ?>
<section class="card no-print">
    <form method="get" class="filter-bar wide" id="rekapFilter" data-validate novalidate>
        <div class="form-group">
            <label>Kelas</label>
            <select name="kelas_id">
                <?php foreach ($kelasOptions as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $k['id'] === $kelasId ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="dari" value="<?= e($dari) ?>" required>
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="sampai" value="<?= e($sampai) ?>" required data-after="dari" data-after-equal data-msg-after="Tanggal akhir tidak boleh sebelum tanggal awal.">
            <small class="field-error"></small>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Tampilkan</button>
            <button type="button" class="btn" data-print>Cetak</button>
        </div>
    </form>
    <?php if ($rangeError): ?>
        <div class="alert alert-warning">Tanggal akhir lebih kecil dari tanggal awal, periode disesuaikan.</div>
    <?php endif; ?>
</section>

<section class="card report">
    <header class="print-only report-head">
        <h2><?= e(APP_SCHOOL) ?></h2>
        <h3>REKAPITULASI KEHADIRAN SISWA</h3>
    </header>
    <div class="report-meta">
        <div><span>Kelas</span>: <strong><?= e($kelasInfo['nama_kelas'] ?? '-') ?></strong></div>
        <div><span>Tahun Ajaran</span>: <?= e(($kelasInfo['tahun'] ?? '-') . ' ' . ($kelasInfo['semester'] ?? '')) ?></div>
        <div><span>Periode</span>: <?= e(tgl_indo($dari)) ?> s.d. <?= e(tgl_indo($sampai)) ?></div>
        <div><span>Wali Kelas</span>: <?= e($kelasInfo['wali'] ?? '-') ?></div>
    </div>

    <div class="table-wrap">
        <table class="table table-report">
            <thead>
                <tr><th>No</th><th>Nama Siswa</th><th>NIS</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th>Total</th><th>% Hadir</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rekap as $i => $r):
                $persen = persen_hadir($r['hadir'], $r['total']); ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['username']) ?></td>
                    <td><?= (int) $r['hadir'] ?></td>
                    <td><?= (int) $r['izin'] ?></td>
                    <td><?= (int) $r['sakit'] ?></td>
                    <td><?= (int) $r['alpa'] ?></td>
                    <td><?= (int) $r['total'] ?></td>
                    <td>
                        <div class="meter"><span class="<?= $persen < 75 ? 'low' : '' ?>" style="width: <?= $persen ?>%"></span></div>
                        <strong class="<?= $persen < 75 && $r['total'] > 0 ? 'text-danger' : '' ?>"><?= number_format($persen, 1, ',', '.') ?>%</strong>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rekap): ?><tr><td colspan="9" class="empty">Tidak ada siswa pada kelas ini.</td></tr><?php endif; ?>
            </tbody>
            <?php if ($rekap): ?>
            <tfoot>
                <tr>
                    <th colspan="3">Jumlah</th>
                    <th><?= $sum['hadir'] ?></th><th><?= $sum['izin'] ?></th><th><?= $sum['sakit'] ?></th><th><?= $sum['alpa'] ?></th><th><?= $sum['total'] ?></th>
                    <th><?= number_format(persen_hadir($sum['hadir'], $sum['total']), 1, ',', '.') ?>%</th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <p class="muted small">Persentase kehadiran = jumlah hadir &divide; total hari yang terinput &times; 100%. Merah = di bawah 75%.</p>

    <h3 class="section-title">Rekap Pengajuan Izin / Sakit pada Periode</h3>
    <div class="table-wrap">
        <table class="table table-report">
            <thead><tr><th>Siswa</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($izinList as $iz): ?>
                <tr>
                    <td><?= e($iz['nama']) ?></td>
                    <td><?= e(ucfirst($iz['jenis'])) ?></td>
                    <td><?= e(tgl_indo($iz['tanggal_mulai'])) ?><?= $iz['tanggal_mulai'] !== $iz['tanggal_selesai'] ? ' s.d. ' . e(tgl_indo($iz['tanggal_selesai'])) : '' ?></td>
                    <td class="wrap"><?= e($iz['alasan']) ?></td>
                    <td><?= status_badge($iz['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$izinList): ?><tr><td colspan="5" class="empty">Tidak ada pengajuan pada periode ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="signature print-only">
        <p>Dicetak pada <?= e(tgl_indo(date('Y-m-d'))) ?></p>
        <p>Wali Kelas,</p>
        <br><br><br>
        <p><strong><u><?= e($kelasInfo['wali'] ?? '................................') ?></u></strong></p>
    </div>
</section>
<?php endif; ?>
