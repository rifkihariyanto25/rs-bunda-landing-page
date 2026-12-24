<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) input('id');
    $peran = input('peran');
    if ($id === (int) $admin['id']) {
        flash('Anda tidak dapat mengubah akun sendiri.');
    } elseif (!in_array($peran, PERAN, true)) {
        flash('Peran tidak dikenal.');
    } else {
        mysqli_execute_query(db(), 'UPDATE tbl_user SET peran = ?, aktif = ? WHERE id = ?', [$peran, input('aktif') === '1' ? 1 : 0, $id]);
        // Akun dokter dihubungkan dengan satu data dokter.
        mysqli_execute_query(db(), 'UPDATE tbl_dokter SET user_id = NULL WHERE user_id = ?', [$id]);
        if ($peran === 'dokter' && (int) input('dokter_id')) {
            mysqli_execute_query(db(), 'UPDATE tbl_dokter SET user_id = ? WHERE id = ? AND user_id IS NULL', [$id, (int) input('dokter_id')]);
        }
        flash('Akun diperbarui.');
    }
    redirect('pengguna.php?' . http_build_query(['cari' => ambil('cari')]));
}

$cari = ambil('cari');
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$daftar = semua('SELECT id, fullname, email, peran, aktif FROM tbl_user WHERE fullname LIKE ? OR email LIKE ? ORDER BY peran DESC, fullname LIMIT 100', [$pola, $pola]);

$dokter = semua('SELECT id, nama, user_id FROM tbl_dokter WHERE aktif = 1 ORDER BY nama');

halaman_awal('Pengguna', 'pengguna');
?>
<div class="wadah">
    <h1>Pengguna</h1>
    <form method="get" class="saring">
        <label>Cari <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Nama atau email"></label>
        <button type="submit" class="btn btn-garis">Cari</button>
    </form>
    <div class="tabel" tabindex="0" role="region" aria-label="Daftar pengguna"><table>
        <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran dan status</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $u): ?>
            <tr><td><?= e($u['fullname']) ?></td><td><?= e($u['email']) ?></td><td>
                <?php if ((int) $u['id'] === (int) $admin['id']): ?>Admin (akun Anda)
                <?php else: ?>
                    <form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <select name="peran" class="input-kecil" aria-label="Peran <?= e($u['fullname']) ?>"><?php foreach (PERAN as $p): ?><option<?= $u['peran'] === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select>
                        <select name="dokter_id" class="input-kecil" aria-label="Data dokter untuk <?= e($u['fullname']) ?>">
                            <option value="0">bukan dokter</option>
                            <?php foreach ($dokter as $d): if ($d['user_id'] === null || (int) $d['user_id'] === (int) $u['id']): ?>
                                <option value="<?= (int) $d['id'] ?>"<?= (int) $d['user_id'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($d['nama']) ?></option>
                            <?php endif; endforeach; ?>
                        </select>
                        <select name="aktif" class="input-kecil" aria-label="Status <?= e($u['fullname']) ?>"><option value="1">aktif</option><option value="0"<?= $u['aktif'] ? '' : ' selected' ?>>nonaktif</option></select>
                        <button type="submit" class="btn btn-kecil btn-garis">Simpan</button>
                    </form>
                <?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php halaman_akhir(); ?>
