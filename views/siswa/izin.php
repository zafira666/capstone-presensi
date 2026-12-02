<?php
require_once __DIR__ . '/../../config/app.php';
$user = require_role('siswa');
$pageTitle  = 'Pengajuan Izin / Sakit';
$activeMenu = 'izin';

$old = pull_old_input();
$val = fn(string $k, string $d = '') => e($old[$k] ?? $d);

$riwayat = db_all(
    'SELECT i.*, a.nama AS approver
     FROM pengajuan_izin i
     LEFT JOIN users a ON a.id = i.approved_by
     WHERE i.siswa_id = ?
     ORDER BY i.created_at DESC',
    'i',
    [$user['id']]
);
$minDate = date('Y-m-d', strtotime('-7 days'));

include __DIR__ . '/../layout/header.php';
?>
<div class="grid-2 wide-left">
    <section class="card">
        <h2>Form Pengajuan Baru</h2>
        <form method="post" action="<?= e(url('actions/izin_submit.php')) ?>" enctype="multipart/form-data" data-validate novalidate id="formIzin">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Jenis Pengajuan</label>
                <select name="jenis" required>
                    <option value="">-- pilih --</option>
                    <option value="izin"  <?= ($old['jenis'] ?? '') === 'izin'  ? 'selected' : '' ?>>Izin</option>
                    <option value="sakit" <?= ($old['jenis'] ?? '') === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" required min="<?= $minDate ?>" value="<?= $val('tanggal_mulai') ?>">
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" required min="<?= $minDate ?>" value="<?= $val('tanggal_selesai') ?>"
                           data-after="tanggal_mulai" data-after-equal data-msg-after="Tanggal selesai tidak boleh sebelum tanggal mulai.">
                    <small class="field-error"></small>
                </div>
            </div>
            <p class="calc" id="lamaIzin" hidden></p>
            <div class="form-group">
                <label>Alasan</label>
                <textarea name="alasan" rows="3" required minlength="10" maxlength="500" placeholder="Jelaskan alasan secara singkat (min. 10 karakter)"><?= $val('alasan') ?></textarea>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Foto Bukti (surat dokter / surat izin)</label>
                <input type="file" name="bukti" required accept="image/jpeg,image/png" data-max-mb="2" data-accept="image/jpeg,image/png">
                <small class="muted">Format JPG/PNG, maksimal 2 MB.</small>
                <small class="field-error"></small>
                <img id="previewBukti" class="preview" alt="Pratinjau bukti" hidden>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan</button>
        </form>
    </section>

    <section class="card">
        <h2>Riwayat Pengajuan</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td>
                            <?= e(tgl_indo($r['tanggal_mulai'])) ?>
                            <?= $r['tanggal_mulai'] !== $r['tanggal_selesai'] ? '<br><small class="muted">s.d. ' . e(tgl_indo($r['tanggal_selesai'])) . '</small>' : '' ?>
                        </td>
                        <td><?= status_badge($r['jenis']) ?></td>
                        <td>
                            <?= status_badge($r['status']) ?>
                            <?php if ($r['catatan_approver']): ?><br><small class="muted">"<?= e($r['catatan_approver']) ?>"</small><?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ($r['bukti_foto']): ?>
                                <a class="btn btn-sm" target="_blank" rel="noopener" href="<?= e(url('actions/bukti.php?id=' . $r['id'])) ?>">Bukti</a>
                            <?php endif; ?>
                            <?php if ($r['status'] === 'pending'): ?>
                                <form method="post" action="<?= e(url('actions/izin_cancel.php')) ?>" class="inline" data-confirm="Batalkan pengajuan ini?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Batal</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$riwayat): ?><tr><td colspan="4" class="empty">Belum ada pengajuan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
