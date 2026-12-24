<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_peran('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses_form(fn () => bayar_rawat((int) input('id'), input('metode')), 'Pembayaran rawat inap dicatat.', 'inap.php');
}

// Kasir hanya melihat identitas dan biaya, bukan diagnosis.
$daftar = semua('SELECT r.id, r.hari, r.biaya_lain, r.total, r.metode, r.dibayar, p.nama, p.no_rm, k.nama AS kamar
                 FROM tbl_rawat r JOIN tbl_pasien p ON p.id = r.pasien_id JOIN tbl_kamar k ON k.id = r.kamar_id
                 WHERE r.keluar IS NOT NULL AND (r.dibayar IS NULL OR DATE(r.dibayar) = CURDATE()) ORDER BY r.dibayar IS NOT NULL, r.id');
halaman_awal('Tagihan rawat inap', 'tagihan_inap');
?>
<div class="sedang">
    <h1>Tagihan rawat inap</h1>
    <?php if (!$daftar): ?><div class="kosong"><p>Tidak ada tagihan. Tagihan muncul setelah pasien dipulangkan.</p></div><?php endif; ?>
    <?php foreach ($daftar as $d): ?>
        <article class="panel blok-bawah">
            <h2><?= e($d['nama']) ?>, <?= e($d['no_rm']) ?></h2>
            <dl class="rinci">
                <dt>Kamar</dt><dd><?= e($d['kamar']) ?>, <?= (int) $d['hari'] ?> hari</dd>
                <dt>Biaya lain</dt><dd><?= rupiah((int) $d['biaya_lain']) ?></dd>
                <dt>Total</dt><dd><strong><?= rupiah((int) $d['total']) ?></strong></dd>
                <?php if ($d['dibayar']): ?><dt>Lunas</dt><dd><?= e(METODE[$d['metode']]) ?>, <?= e($d['dibayar']) ?></dd><?php endif; ?>
            </dl>
            <?php if (!$d['dibayar']): ?>
                <form method="post" class="aksi tanpa-cetak"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <select name="metode" class="input-kecil" aria-label="Metode bayar <?= e($d['nama']) ?>"><?php foreach (METODE as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
                    <button type="submit" class="btn btn-kecil">Catat lunas</button></form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <p class="tanpa-cetak"><button type="button" class="btn btn-garis" data-cetak hidden>Cetak halaman</button></p>
</div>
<?php halaman_akhir(); ?>
