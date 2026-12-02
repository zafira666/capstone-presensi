<?php
/** Baris tabel pengguna. Butuh: $rows (array) dan $user (admin yang login). */
if (!$rows): ?>
    <tr><td colspan="5" class="empty">Tidak ada data yang cocok.</td></tr>
<?php endif;

foreach ($rows as $r):
    $payload = [
        'id' => $r['id'], 'nama' => $r['nama'], 'username' => $r['username'],
        'role' => $r['role'], 'kelas_id' => $r['kelas_id'] ?? '',
    ];
    ?>
    <tr>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['username']) ?></td>
        <td><span class="badge badge-role-<?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span></td>
        <td><?= e($r['nama_kelas'] ?? '-') ?></td>
        <td class="actions no-print">
            <button type="button" class="btn btn-sm" data-modal-open="modalUser"
                    data-title="Ubah Pengguna" data-fill="<?= e(json_encode($payload)) ?>">Ubah</button>
            <?php if ((int) $r['id'] !== $user['id']): ?>
                <form method="post" action="<?= e(url('actions/user_action.php')) ?>" class="inline"
                      data-confirm="Hapus pengguna &quot;<?= e($r['nama']) ?>&quot;? Data presensi &amp; pengajuannya ikut terhapus.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="mode" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
