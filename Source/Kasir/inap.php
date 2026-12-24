<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_peran('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses_form(fn () => bayar_tagihan(input('jenis') === 'igd' ? 'igd' : 'rawat', (int) input('id'), input('metode')), 'Pembayaran dicatat.', 'inap.php');
}

// Kasir hanya melihat identitas dan biaya per kelompok, bukan diagnosis atau nama pemeriksaan.
$tagihan = semua("SELECT 'rawat' AS jenis, r.id, r.hari, r.biaya_lain, r.total, r.metode, r.dibayar, r.penjamin, r.sep, p.nama, p.no_rm, k.nama AS kamar, 'pulang' AS status
        FROM tbl_rawat r JOIN tbl_pasien p ON p.id = r.pasien_id JOIN tbl_kamar k ON k.id = r.kamar_id
        WHERE r.keluar IS NOT NULL AND (r.dibayar IS NULL OR DATE(r.dibayar) = CURDATE())
    UNION ALL
    SELECT 'igd', g.id, 0, 0, g.total, g.metode, g.dibayar, g.penjamin, g.sep, p.nama, p.no_rm, '', g.status
        FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id
        WHERE g.status <> 'observasi' AND (g.dibayar IS NULL OR DATE(g.dibayar) = CURDATE())
        AND EXISTS (SELECT 1 FROM tbl_biaya b WHERE b.igd_id = g.id)
    ORDER BY dibayar IS NOT NULL, id");
halaman_awal('Tagihan IGD dan rawat inap', 'tagihan_inap');
?>
<div class="sedang">
    <h1>Tagihan IGD dan rawat inap</h1>
    <?php if (!$tagihan): ?><div class="kosong"><p>Tidak ada tagihan. Tagihan muncul setelah pasien meninggalkan IGD atau dipulangkan.</p></div><?php endif; ?>
    <?php foreach ($tagihan as $d): $igd = $d['jenis'] === 'igd'; $menunggu = $d['status'] === 'rawat_inap'; ?>
        <article class="panel blok-bawah">
            <h2><?= e($d['nama']) ?>, <?= e($d['no_rm']) ?></h2>
            <dl class="rinci">
                <dt>Layanan</dt><dd><?= $igd ? 'IGD' : 'Rawat inap, ' . e($d['kamar']) . ', ' . (int) $d['hari'] . ' hari' ?></dd>
                <?php if ($d['penjamin'] !== 'umum'): ?><dt>Penjamin</dt><dd><?= e(PENJAMIN[$d['penjamin']]) ?>, <?= e($d['sep']) ?></dd><?php endif; ?>
                <?php foreach (semua('SELECT kategori, SUM(jumlah * tarif) AS n FROM tbl_biaya WHERE ' . kolom_biaya($d['jenis']) . ' = ? GROUP BY kategori', [$d['id']]) as $b): ?>
                    <dt><?= $b['kategori'] === 'penunjang' ? 'Lab dan radiologi' : e(ucfirst($b['kategori'])) ?></dt><dd><?= rupiah((int) $b['n']) ?></dd>
                <?php endforeach; ?>
                <?php if ((int) $d['biaya_lain']): ?><dt>Biaya lain</dt><dd><?= rupiah((int) $d['biaya_lain']) ?></dd><?php endif; ?>
                <?php if (!$menunggu): ?><dt>Total</dt><dd><strong><?= rupiah((int) $d['total']) ?></strong></dd><?php endif; ?>
                <?php if ($d['dibayar']): ?><dt>Lunas</dt><dd><?= e(METODE[$d['metode']]) ?>, <?= e(waktu_singkat($d['dibayar'])) ?></dd><?php endif; ?>
            </dl>
            <?php if ($menunggu): ?>
                <p>Menunggu pasien masuk ruang rawat. Biaya ini akan digabung ke tagihan rawat inap.</p>
            <?php elseif (!$d['dibayar']): ?>
                <form method="post" class="aksi tanpa-cetak"><?= csrf_field() ?><input type="hidden" name="jenis" value="<?= $d['jenis'] ?>"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <?php if ($d['penjamin'] === 'umum'): ?>
                        <select name="metode" class="input-kecil" aria-label="Metode bayar <?= e($d['nama']) ?>"><?php foreach (array_diff_key(METODE, ['penjamin' => 1]) as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-kecil">Catat lunas</button></form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <p class="tanpa-cetak"><button type="button" class="btn btn-garis" data-cetak hidden>Cetak halaman</button></p>
</div>
<?php halaman_akhir(); ?>
