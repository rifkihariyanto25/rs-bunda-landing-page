<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('perawat', 'dokter', 'petugas');
$id = (int) ambil('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = input('aksi');
    proses_form(function () use ($aksi, $user) {
        if (in_array($aksi, ['obat', 'penunjang', 'tindakan', 'hapus'], true)) {
            aksi_biaya('igd', $aksi, $user);
        } elseif ($aksi === 'keluar') {
            keluar_igd((int) input('id'), input('status'));
        } else {
            daftar_igd(baca_isian_pasien(), (int) input('level'), input('keluhan'));
        }
    }, 'Data IGD disimpan.', 'igd.php' . ($id && $aksi !== 'keluar' ? '?id=' . $id : ''));
}

$pasien = $id ? baris('SELECT g.*, p.nama, p.no_rm FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id WHERE g.id = ?', [$id]) : null;

// Diurutkan menurut kegawatan, lalu waktu datang. Hitam berada di akhir.
$daftar = semua("SELECT g.*, p.nama, p.no_rm, p.alergi FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id WHERE g.status = 'observasi' ORDER BY g.level, g.masuk");
// Disarankan rawat inap tetapi belum didaftarkan, sehingga biayanya belum tertagih.
$menunggu = semua("SELECT g.id, p.nama, p.no_rm FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id
    WHERE g.status = 'rawat_inap' AND EXISTS (SELECT 1 FROM tbl_biaya b WHERE b.igd_id = g.id) ORDER BY g.keluar");
halaman_awal('IGD', 'igd');
?>
<div class="wadah">
    <h1>Instalasi gawat darurat</h1>
    <?php if ($pasien): ?>
        <section class="panel blok-bawah">
            <h2><?= e($pasien['nama']) ?>, <?= e($pasien['no_rm']) ?></h2>
            <p><?= e($pasien['keluhan']) ?><?= $pasien['penjamin'] !== 'umum' ? '. ' . e(PENJAMIN[$pasien['penjamin']]) . ', ' . e($pasien['sep']) : '' ?></p>
            <?php panel_biaya('igd', $id, $user); ?>
        </section>
    <?php endif; ?>
    <?php if ($menunggu): ?>
        <section class="panel blok-bawah">
            <h2>Menunggu masuk ruang rawat</h2>
            <p>Daftarkan di menu Rawat inap. Jika batal dirawat, pilih tindak lanjut lain.</p>
            <?php foreach ($menunggu as $m): ?>
                <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="keluar"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <label><?= e($m['nama']) ?>, <?= e($m['no_rm']) ?> <select name="status"><option value="pulang">Pulang</option><option value="dirujuk">Dirujuk</option></select></label>
                    <button type="submit" class="btn btn-kecil">Batal rawat inap</button></form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <?php if (!$daftar): ?><div class="kosong"><p>Tidak ada pasien dalam observasi.</p></div>
    <?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Pasien IGD"><table>
        <thead><tr><th scope="col">Triase</th><th scope="col">Pasien</th><th scope="col">Keluhan</th><th scope="col">Datang</th><th scope="col">Tindak lanjut</th></tr></thead>
        <tbody><?php foreach ($daftar as $d): ?>
            <tr><td><span class="status igd-<?= (int) $d['level'] ?>"><?= LEVEL_IGD[$d['level']] ?></span></td>
                <td><a href="?id=<?= (int) $d['id'] ?>"><?= e($d['nama']) ?></a><br><?= e($d['no_rm']) ?><?= $d['alergi'] !== '' ? '<br><strong>Alergi: ' . e($d['alergi']) . '</strong>' : '' ?></td>
                <td><?= e($d['keluhan']) ?></td><td><?= e($d['masuk']) ?></td>
                <td><form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="keluar"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <select name="status" class="input-kecil" aria-label="Tindak lanjut <?= e($d['nama']) ?>"><option value="pulang">Pulang</option><option value="rawat_inap">Rawat inap</option><option value="dirujuk">Dirujuk</option></select>
                    <button type="submit" class="btn btn-kecil">Simpan</button></form></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <section class="blok">
        <h2>Pasien datang</h2>
        <form method="post" class="form panel"><?= csrf_field() ?><?= isian_pasien(true) ?>
            <label>Tingkat triase <select name="level" required><?php foreach (LEVEL_IGD as $n => $l): ?><option value="<?= $n ?>"><?= $l ?></option><?php endforeach; ?></select></label>
            <label>Keluhan <input type="text" name="keluhan" maxlength="500" required></label>
            <button type="submit" class="btn">Masukkan ke IGD</button>
        </form>
    </section>
</div>
<?php halaman_akhir(); ?>
