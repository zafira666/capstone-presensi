<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Jadwal Pelajaran';
$activeMenu = 'jadwal';

$kelasList = all_kelas();
$kelasIds  = array_map('intval', array_column($kelasList, 'id'));
$kelasId   = (int) ($_GET['kelas_id'] ?? ($kelasIds[0] ?? 0));
if (!in_array($kelasId, $kelasIds, true)) {
    $kelasId = $kelasIds[0] ?? 0;
}

$rows = $kelasId ? db_all(
    "SELECT j.*, k.nama_kelas
     FROM jadwal_pelajaran j
     INNER JOIN kelas k ON k.id = j.kelas_id
     WHERE j.kelas_id = ?
     ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat'), j.jam_mulai",
    'i',
    [$kelasId]
) : [];

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <div class="card-head">
        <form method="get" class="filter-bar">
            <select name="kelas_id" data-autosubmit>
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= (int) $k['id'] === $kelasId ? 'selected' : '' ?>><?= e($k['nama_kelas'] . ' (' . $k['tahun'] . ' ' . $k['semester'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($kelasId): ?>
            <button type="button" class="btn btn-primary" data-modal-open="modalJadwal" data-title="Tambah Jadwal"
                    data-fill="<?= e(json_encode(['kelas_id' => $kelasId])) ?>">+ Tambah Jadwal</button>
        <?php endif; ?>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Hari</th><th>Jam</th><th>Mata Pelajaran</th><th>Guru Pengajar</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['hari']) ?></td>
                    <td><?= e(substr($r['jam_mulai'], 0, 5) . ' - ' . substr($r['jam_selesai'], 0, 5)) ?></td>
                    <td><?= e($r['mata_pelajaran']) ?></td>
                    <td><?= e($r['guru_pengajar']) ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-sm" data-modal-open="modalJadwal" data-title="Ubah Jadwal"
                                data-fill="<?= e(json_encode([
                                    'id' => $r['id'], 'kelas_id' => $r['kelas_id'], 'hari' => $r['hari'],
                                    'jam_mulai' => substr($r['jam_mulai'], 0, 5), 'jam_selesai' => substr($r['jam_selesai'], 0, 5),
                                    'mata_pelajaran' => $r['mata_pelajaran'], 'guru_pengajar' => $r['guru_pengajar'],
                                ])) ?>">Ubah</button>
                        <form method="post" action="<?= e(url('actions/jadwal_action.php')) ?>" class="inline" data-confirm="Hapus jadwal ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="kelas_id" value="<?= (int) $r['kelas_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada jadwal untuk kelas ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="modalJadwal" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3 data-modal-title>Tambah Jadwal</h3><button type="button" class="modal-x" data-modal-close>&times;</button></div>
        <form method="post" action="<?= e(url('actions/jadwal_action.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="save">
            <input type="hidden" name="id" value="">
            <input type="hidden" name="kelas_id" value="<?= $kelasId ?>">
            <div class="form-group">
                <label>Hari</label>
                <select name="hari" required>
                    <option value="">-- pilih --</option>
                    <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $h): ?><option><?= $h ?></option><?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Jam Mulai</label>
                    <input type="time" name="jam_mulai" required>
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Jam Selesai</label>
                    <input type="time" name="jam_selesai" required data-after="jam_mulai" data-msg-after="Jam selesai harus lebih besar dari jam mulai.">
                    <small class="field-error"></small>
                </div>
            </div>
            <div class="form-group">
                <label>Mata Pelajaran</label>
                <input type="text" name="mata_pelajaran" required maxlength="100">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Guru Pengajar</label>
                <input type="text" name="guru_pengajar" required maxlength="100">
                <small class="field-error"></small>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
