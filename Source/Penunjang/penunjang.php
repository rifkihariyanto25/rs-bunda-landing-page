<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('lab');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        input('asal') === 'inap' ? isi_hasil_inap((int) input('id'), input('hasil'))
            : isi_hasil((int) input('id'), input('hasil'), (int) $user['id']);
        flash('Hasil disimpan.');
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
    redirect('penunjang.php');
}

$antre = semua('SELECT u.id, u.nama, x.nama AS pasien, x.rekam_medik FROM tbl_penunjang u JOIN tbl_pendaftaran x ON x.id = u.pendaftaran_id WHERE u.selesai IS NULL ORDER BY u.id');
$selesai = semua('SELECT u.nama, x.id, x.nama AS pasien FROM tbl_penunjang u JOIN tbl_pendaftaran x ON x.id = u.pendaftaran_id WHERE DATE(u.selesai) = CURDATE() ORDER BY u.selesai DESC');
$antreInap = semua("SELECT b.id, b.nama, p.nama AS pasien, p.no_rm, IF(b.igd_id IS NULL, 'Rawat inap', 'IGD') AS asal FROM tbl_biaya b
    LEFT JOIN tbl_igd g ON g.id = b.igd_id LEFT JOIN tbl_rawat r ON r.id = b.rawat_id JOIN tbl_pasien p ON p.id = COALESCE(g.pasien_id, r.pasien_id)
    WHERE b.kategori = 'penunjang' AND b.selesai IS NULL ORDER BY b.id");
halaman_awal('Lab dan radiologi', 'penunjang');
?>
<div class="sedang">
    <h1>Lab dan radiologi</h1>
    <?php if (!$antre && !$antreInap): ?><div class="kosong"><p>Tidak ada permintaan pemeriksaan dari dokter.</p></div><?php endif; ?>
    <?php foreach ($antre as $a): $i = (int) $a['id']; ?>
        <form method="post" class="form panel blok-bawah">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>">
            <h2><?= e($a['nama']) ?></h2>
            <p><?= e($a['pasien']) ?>, <?= e($a['rekam_medik']) ?></p>
            <label for="hasil<?= $i ?>">Hasil</label><textarea id="hasil<?= $i ?>" name="hasil" rows="4" maxlength="5000" required></textarea>
            <button type="submit" class="btn">Simpan hasil</button>
        </form>
    <?php endforeach; ?>
    <?php foreach ($antreInap as $a): $i = (int) $a['id']; ?>
        <form method="post" class="form panel blok-bawah">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>"><input type="hidden" name="asal" value="inap">
            <h2><?= e($a['nama']) ?></h2>
            <p><?= e($a['pasien']) ?>, <?= e($a['no_rm']) ?> (<?= $a['asal'] ?>)</p>
            <label for="inap<?= $i ?>">Hasil</label><textarea id="inap<?= $i ?>" name="hasil" rows="4" maxlength="5000" required></textarea>
            <button type="submit" class="btn">Simpan hasil</button>
        </form>
    <?php endforeach; ?>
    <?php if ($selesai): ?>
        <section class="blok"><h2>Selesai hari ini</h2>
            <ul><?php foreach ($selesai as $s): ?><li><a href="../Cetak/cetak.php?jenis=hasil&amp;id=<?= (int) $s['id'] ?>">Cetak <?= e($s['nama']) ?>, <?= e($s['pasien']) ?></a></li><?php endforeach; ?></ul>
        </section>
    <?php endif; ?>
</div>
<?php halaman_akhir(); ?>
