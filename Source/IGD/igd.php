<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_peran('perawat', 'dokter', 'petugas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses_form(fn () => input('aksi') === 'keluar'
        ? keluar_igd((int) input('id'), input('status'))
        : daftar_igd(baca_isian_pasien(), (int) input('level'), input('keluhan')), 'Data IGD disimpan.', 'igd.php');
}

// Diurutkan menurut kegawatan, lalu waktu datang. Hitam berada di akhir.
$daftar = semua("SELECT g.*, p.nama, p.no_rm, p.alergi FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id WHERE g.status = 'observasi' ORDER BY g.level, g.masuk");
halaman_awal('IGD', 'igd');
?>
<div class="wadah">
    <h1>Instalasi gawat darurat</h1>
    <?php if (!$daftar): ?><div class="kosong"><p>Tidak ada pasien dalam observasi.</p></div>
    <?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Pasien IGD"><table>
        <thead><tr><th scope="col">Triase</th><th scope="col">Pasien</th><th scope="col">Keluhan</th><th scope="col">Datang</th><th scope="col">Tindak lanjut</th></tr></thead>
        <tbody><?php foreach ($daftar as $d): ?>
            <tr><td><span class="status igd-<?= (int) $d['level'] ?>"><?= LEVEL_IGD[$d['level']] ?></span></td>
                <td><?= e($d['nama']) ?><br><?= e($d['no_rm']) ?><?= $d['alergi'] !== '' ? '<br><strong>Alergi: ' . e($d['alergi']) . '</strong>' : '' ?></td>
                <td><?= e($d['keluhan']) ?></td><td><?= e($d['masuk']) ?></td>
                <td><form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="keluar"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <select name="status" class="input-kecil" aria-label="Tindak lanjut <?= e($d['nama']) ?>"><option value="pulang">Pulang</option><option value="rawat_inap">Rawat inap</option><option value="dirujuk">Dirujuk</option></select>
                    <button type="submit" class="btn btn-kecil">Simpan</button></form></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <section class="blok">
        <h2>Pasien datang</h2>
        <form method="post" class="form panel"><?= csrf_field() ?><?= isian_pasien() ?>
            <label>Tingkat triase <select name="level" required><?php foreach (LEVEL_IGD as $n => $l): ?><option value="<?= $n ?>"><?= $l ?></option><?php endforeach; ?></select></label>
            <label>Keluhan <input type="text" name="keluhan" maxlength="500" required></label>
            <button type="submit" class="btn">Masukkan ke IGD</button>
        </form>
    </section>
</div>
<?php halaman_akhir(); ?>
