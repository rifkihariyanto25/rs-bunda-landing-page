<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('perawat', 'dokter', 'petugas');
$dokterBoleh = $user['peran'] === 'dokter' || adalah_admin($user);
$id = (int) ambil('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = input('aksi');
    proses_form(function () use ($aksi, $user, $dokterBoleh, $id) {
        if (in_array($aksi, ['obat', 'penunjang', 'tindakan', 'hapus'], true)) {
            aksi_biaya('rawat', $aksi, $user);
        } elseif ($aksi === 'masuk') {
            rawat_masuk(baca_isian_pasien(), (int) input('kamar_id'), (int) input('dokter_id'), input('diagnosis'));
        } elseif ($aksi === 'catatan' && in_array($user['peran'], ['dokter', 'perawat', 'admin', 'superadmin'], true)) {
            catat_perkembangan($id, $user['fullname'], input('isi'));
        } elseif ($aksi === 'pulang' && $dokterBoleh) {
            pulangkan($id, input('ringkasan'), (int) input('biaya_lain'));
        } elseif ($aksi === 'kamar' && adalah_admin($user)) {
            if (input('nama') === '' || input('kelas') === '' || !ctype_digit(input('tarif'))) {
                throw new AturanDilanggar('Isi nama, kelas, dan tarif kamar.');
            }
            mysqli_execute_query(db(), 'INSERT IGNORE INTO tbl_kamar (nama, kelas, tarif) VALUES (?, ?, ?)', [input('nama'), input('kelas'), (int) input('tarif')]);
        } else {
            throw new AturanDilanggar('Anda tidak berwenang melakukan tindakan ini.');
        }
    }, 'Data disimpan.', 'inap.php' . ($id && $aksi !== 'pulang' ? '?id=' . $id : ''));
}

$r = $id ? baris('SELECT r.*, p.nama, p.no_rm, p.alergi, k.nama AS kamar, d.nama AS dokter FROM tbl_rawat r JOIN tbl_pasien p ON p.id = r.pasien_id
                  JOIN tbl_kamar k ON k.id = r.kamar_id JOIN tbl_dokter d ON d.id = r.dokter_id WHERE r.id = ?', [$id]) : null;
$kamar = semua('SELECT k.*, r.id AS rawat_id, p.nama AS pasien FROM tbl_kamar k LEFT JOIN tbl_rawat r ON r.kamar_id = k.id AND r.keluar IS NULL
                LEFT JOIN tbl_pasien p ON p.id = r.pasien_id ORDER BY k.nama');
halaman_awal('Rawat inap', 'inap');
?>
<div class="wadah">
    <h1>Rawat inap</h1>
<?php if ($r): ?>
    <section class="panel">
        <h2><?= e($r['nama']) ?>, <?= e($r['no_rm']) ?></h2>
        <?php if ($r['alergi'] !== ''): ?><p class="notice peringatan">Alergi: <?= e($r['alergi']) ?></p><?php endif; ?>
        <p><?= e($r['kamar']) ?>, <?= e($r['dokter']) ?>. Masuk <?= e($r['masuk']) ?>.</p>
        <p>Diagnosis masuk: <?= e($r['diagnosis']) ?></p>
        <?php foreach (semua('SELECT * FROM tbl_catatan WHERE rawat_id = ? ORDER BY id', [$id]) as $c): ?>
            <p><strong><?= e($c['waktu']) ?>, <?= e($c['nama']) ?>.</strong> <?= e($c['isi']) ?></p>
        <?php endforeach; ?>
        <?php panel_biaya('rawat', $id, $user); ?>
        <?php if ($r['keluar'] === null): ?>
            <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="aksi" value="catatan">
                <label>Catatan perkembangan <textarea name="isi" rows="3" maxlength="3000" required></textarea></label>
                <button type="submit" class="btn">Tambah catatan</button></form>
            <?php if ($dokterBoleh): ?>
                <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="aksi" value="pulang">
                    <label>Ringkasan pulang <textarea name="ringkasan" rows="3" maxlength="5000" required></textarea></label>
                    <label>Biaya lain yang belum dicatat di atas (Rp) <input type="number" name="biaya_lain" min="0" value="0"></label>
                    <button type="submit" class="btn btn-garis">Pulangkan pasien</button></form>
            <?php endif; ?>
        <?php else: ?>
            <p>Pulang <?= e($r['keluar']) ?>. Ringkasan: <?= e($r['ringkasan']) ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
    <section class="blok">
        <h2>Tempat tidur</h2>
        <?php if (!$kamar): ?><div class="kosong"><p>Belum ada data kamar. Admin dapat menambahkannya di bawah.</p></div>
        <?php else: ?>
        <div class="tabel" tabindex="0" role="region" aria-label="Tempat tidur"><table>
            <thead><tr><th scope="col">Kamar</th><th scope="col">Kelas</th><th scope="col">Tarif per hari</th><th scope="col">Pasien</th></tr></thead>
            <tbody><?php foreach ($kamar as $k): ?><tr><td><?= e($k['nama']) ?></td><td><?= e($k['kelas']) ?></td><td><?= rupiah((int) $k['tarif']) ?></td>
                <td><?php if ($k['rawat_id']): ?><a href="?id=<?= (int) $k['rawat_id'] ?>"><?= e($k['pasien']) ?></a><?php else: ?>Kosong<?php endif; ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
    </section>
    <section class="blok">
        <h2>Pasien masuk</h2>
        <form method="post" class="form panel"><?= csrf_field() ?><input type="hidden" name="aksi" value="masuk"><?= isian_pasien(true) ?>
            <label>Kamar <select name="kamar_id" required><option value="">Pilih kamar kosong</option><?php foreach ($kamar as $k): if (!$k['rawat_id']): ?><option value="<?= (int) $k['id'] ?>"><?= e($k['nama']) ?></option><?php endif; endforeach; ?></select></label>
            <label>Dokter penanggung jawab <select name="dokter_id" required><?php foreach (semua('SELECT id, nama FROM tbl_dokter WHERE aktif = 1 ORDER BY nama') as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['nama']) ?></option><?php endforeach; ?></select></label>
            <label>Diagnosis masuk <input type="text" name="diagnosis" maxlength="500" required></label>
            <button type="submit" class="btn">Daftarkan rawat inap</button>
        </form>
    </section>
<?php if (adalah_admin($user)): ?>
    <section class="blok">
        <h2>Tambah kamar</h2>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="kamar">
            <label>Nama <input type="text" name="nama" maxlength="50" required></label>
            <label>Kelas <input type="text" name="kelas" maxlength="20" required></label>
            <label>Tarif per hari <input type="number" name="tarif" min="0" required></label>
            <button type="submit" class="btn">Tambah kamar</button></form>
    </section>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
