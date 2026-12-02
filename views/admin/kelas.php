<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Data Kelas';
$activeMenu = 'kelas';

$rows = db_all(
    "SELECT k.id, k.nama_kelas, k.tahun_ajaran_id, k.wali_id,
            t.nama AS tahun, t.semester, w.nama AS wali, COUNT(s.id) AS jml_siswa
     FROM kelas k
     INNER JOIN tahun_ajaran t ON t.id = k.tahun_ajaran_id
     LEFT JOIN users w ON w.id = k.wali_id
     LEFT JOIN users s ON s.kelas_id = k.id AND s.role = 'siswa'
     GROUP BY k.id, k.nama_kelas, k.tahun_ajaran_id, k.wali_id, t.nama, t.semester, w.nama
     ORDER BY t.nama DESC, k.nama_kelas"
);
$tahunList = db_all('SELECT id, nama, semester FROM tahun_ajaran ORDER BY nama DESC, semester');
$waliList  = db_all("SELECT id, nama FROM users WHERE role = 'wali' ORDER BY nama");

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <div class="card-head">
        <h2>Daftar Kelas</h2>
        <button type="button" class="btn btn-primary" data-modal-open="modalKelas" data-title="Tambah Kelas">+ Tambah Kelas</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kelas</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th>Jumlah Siswa</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['nama_kelas']) ?></td>
                    <td><?= e($r['tahun'] . ' ' . $r['semester']) ?></td>
                    <td><?= e($r['wali'] ?? '- belum ditentukan -') ?></td>
                    <td><?= (int) $r['jml_siswa'] ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-sm" data-modal-open="modalKelas" data-title="Ubah Kelas"
                                data-fill="<?= e(json_encode(['id' => $r['id'], 'nama_kelas' => $r['nama_kelas'], 'tahun_ajaran_id' => $r['tahun_ajaran_id'], 'wali_id' => $r['wali_id'] ?? ''])) ?>">Ubah</button>
                        <form method="post" action="<?= e(url('actions/kelas_action.php')) ?>" class="inline"
                              data-confirm="Hapus kelas <?= e($r['nama_kelas']) ?>? Jadwal &amp; presensi kelas ikut terhapus.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada kelas.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="modalKelas" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3 data-modal-title>Tambah Kelas</h3><button type="button" class="modal-x" data-modal-close>&times;</button></div>
        <form method="post" action="<?= e(url('actions/kelas_action.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="save">
            <input type="hidden" name="id" value="">
            <div class="form-group">
                <label>Nama Kelas</label>
                <input type="text" name="nama_kelas" required maxlength="30" placeholder="XI PPLG 1">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Tahun Ajaran</label>
                <select name="tahun_ajaran_id" required>
                    <option value="">-- pilih --</option>
                    <?php foreach ($tahunList as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"><?= e($t['nama'] . ' ' . $t['semester']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Wali Kelas</label>
                <select name="wali_id">
                    <option value="">-- belum ditentukan --</option>
                    <?php foreach ($waliList as $w): ?>
                        <option value="<?= (int) $w['id'] ?>"><?= e($w['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
