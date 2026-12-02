<?php
/** Halaman persetujuan izin (dipakai admin/piket & wali kelas). Butuh: $user. */
$statusFilter = in_array($_GET['status'] ?? 'pending', ['pending', 'disetujui', 'ditolak', ''], true)
    ? ($_GET['status'] ?? 'pending') : 'pending';
$rows = izin_for_review($user, $statusFilter);
$tabs = ['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', '' => 'Semua'];
?>
<section class="card">
    <div class="card-head">
        <div class="tabs">
            <?php foreach ($tabs as $val => $label): ?>
                <a href="?status=<?= e($val) ?>" class="<?= $val === $statusFilter ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Siswa</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r):
                $payload = [
                    'id' => $r['id'], 'nama' => $r['nama'] . ' (' . $r['username'] . ')', 'kelas' => $r['nama_kelas'],
                    'jenis' => ucfirst($r['jenis']),
                    'tanggal' => tgl_indo($r['tanggal_mulai']) . ($r['tanggal_mulai'] !== $r['tanggal_selesai'] ? ' s.d. ' . tgl_indo($r['tanggal_selesai']) : ''),
                    'hari' => count(school_days($r['tanggal_mulai'], $r['tanggal_selesai'])) . ' hari sekolah',
                    'alasan' => $r['alasan'],
                    'bukti_url' => $r['bukti_foto'] ? url('actions/bukti.php?id=' . $r['id']) : '',
                ];
                ?>
                <tr>
                    <td><strong><?= e($r['nama']) ?></strong><br><small class="muted"><?= e($r['nama_kelas']) ?></small></td>
                    <td><?= status_badge($r['jenis']) ?></td>
                    <td><?= e(tgl_indo($r['tanggal_mulai'])) ?><?= $r['tanggal_mulai'] !== $r['tanggal_selesai'] ? '<br><small class="muted">s.d. ' . e(tgl_indo($r['tanggal_selesai'])) . '</small>' : '' ?></td>
                    <td class="wrap"><?= e(mb_strimwidth($r['alasan'], 0, 70, '...')) ?></td>
                    <td>
                        <?= status_badge($r['status']) ?>
                        <?php if ($r['approver']): ?><br><small class="muted">oleh <?= e($r['approver']) ?></small><?php endif; ?>
                        <?php if ($r['catatan_approver']): ?><br><small class="muted">"<?= e($r['catatan_approver']) ?>"</small><?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($r['status'] === 'pending'): ?>
                            <button type="button" class="btn btn-sm btn-primary" data-modal-open="modalReview"
                                    data-title="Tinjau Pengajuan #<?= (int) $r['id'] ?>" data-fill="<?= e(json_encode($payload)) ?>">Tinjau</button>
                        <?php elseif ($r['bukti_foto']): ?>
                            <a class="btn btn-sm" target="_blank" rel="noopener" href="<?= e($payload['bukti_url']) ?>">Lihat Bukti</a>
                        <?php else: ?>
                            <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada pengajuan pada kategori ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="modalReview" aria-hidden="true">
    <div class="modal-box modal-lg">
        <div class="modal-head"><h3 data-modal-title>Tinjau Pengajuan</h3><button type="button" class="modal-x" data-modal-close>&times;</button></div>
        <form method="post" action="<?= e(url('actions/izin_review.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="">
            <dl class="detail">
                <dt>Siswa</dt><dd data-text="nama"></dd>
                <dt>Kelas</dt><dd data-text="kelas"></dd>
                <dt>Jenis</dt><dd data-text="jenis"></dd>
                <dt>Tanggal</dt><dd><span data-text="tanggal"></span> <small class="muted">(<span data-text="hari"></span>)</small></dd>
                <dt>Alasan</dt><dd data-text="alasan"></dd>
            </dl>
            <div class="bukti-box">
                <img data-src="bukti_url" alt="Foto bukti" hidden>
                <p class="muted" data-empty-src="bukti_url">Tidak ada foto bukti.</p>
            </div>
            <div class="form-group">
                <label>Catatan <small class="muted">(wajib jika menolak)</small></label>
                <textarea name="catatan" rows="2" maxlength="255" data-required-when="ditolak" data-msg-required="Catatan wajib diisi saat menolak pengajuan."></textarea>
                <small class="field-error"></small>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close>Batal</button>
                <button type="submit" name="decision" value="ditolak" class="btn btn-danger">Tolak</button>
                <button type="submit" name="decision" value="disetujui" class="btn btn-success">Setujui</button>
            </div>
        </form>
    </div>
</div>
