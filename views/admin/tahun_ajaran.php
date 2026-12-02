<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('admin');
$pageTitle  = 'Tahun Ajaran';
$activeMenu = 'tahun';

$rows = db_all(
    'SELECT t.*, COUNT(k.id) AS jml_kelas
     FROM tahun_ajaran t
     LEFT JOIN kelas k ON k.tahun_ajaran_id = t.id
     GROUP BY t.id, t.nama, t.semester, t.aktif
     ORDER BY t.nama DESC, t.semester'
);

include __DIR__ . '/../layout/header.php';
?>
<section class="card">
    <div class="card-head">
        <h2>Daftar Tahun Ajaran</h2>
        <button type="button" class="btn btn-primary" data-modal-open="modalTahun" data-title="Tambah Tahun Ajaran">+ Tambah</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tahun Ajaran</th><th>Semester</th><th>Jumlah Kelas</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['semester']) ?></td>
                    <td><?= (int) $r['jml_kelas'] ?></td>
                    <td><?= $r['aktif'] ? '<span class="badge badge-hadir">Aktif</span>' : '<span class="badge">Nonaktif</span>' ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-sm" data-modal-open="modalTahun" data-title="Ubah Tahun Ajaran"
                                data-fill="<?= e(json_encode(['id' => $r['id'], 'nama' => $r['nama'], 'semester' => $r['semester'], 'aktif' => (bool) $r['aktif']])) ?>">Ubah</button>
                        <form method="post" action="<?= e(url('actions/tahun_action.php')) ?>" class="inline" data-confirm="Hapus tahun ajaran <?= e($r['nama'] . ' ' . $r['semester']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada data.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="modalTahun" aria-hidden="true">
    <div class="modal-box">
        <div class="modal-head"><h3 data-modal-title>Tambah Tahun Ajaran</h3><button type="button" class="modal-x" data-modal-close>&times;</button></div>
        <form method="post" action="<?= e(url('actions/tahun_action.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="save">
            <input type="hidden" name="id" value="">
            <div class="form-group">
                <label>Tahun Ajaran</label>
                <input type="text" name="nama" required placeholder="2026/2027" pattern="\d{4}/\d{4}" data-msg-pattern="Format harus seperti 2026/2027.">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Semester</label>
                <select name="semester" required>
                    <option value="">-- pilih --</option>
                    <option>Ganjil</option>
                    <option>Genap</option>
                </select>
                <small class="field-error"></small>
            </div>
            <label class="check"><input type="checkbox" name="aktif" value="1"> Jadikan tahun ajaran aktif</label>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
