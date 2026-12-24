<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) input('id');
    try {
        bayar($id, input('metode'), (int) input('diterima'), (int) input('total'), (int) $user['id']);
        redirect('../Cetak/cetak.php?jenis=struk&id=' . $id);
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
        redirect('kasir.php');
    }
}

$belum = semua('SELECT x.* FROM tbl_pendaftaran x JOIN tbl_pemeriksaan m ON m.pendaftaran_id = x.id
                LEFT JOIN tbl_pembayaran b ON b.pendaftaran_id = x.id WHERE b.id IS NULL ORDER BY m.id');
$lunas = semua('SELECT x.id, x.nama, b.total, b.metode FROM tbl_pembayaran b JOIN tbl_pendaftaran x ON x.id = b.pendaftaran_id
                WHERE DATE(b.dibayar) = CURDATE() ORDER BY b.id DESC');

halaman_awal('Kasir', 'kasir');
?>
<div class="wadah">
    <h1>Kasir</h1>
    <section class="blok">
        <h2>Menunggu pembayaran</h2>
        <?php if (!$belum): ?><div class="kosong"><p>Tidak ada tagihan. Tagihan muncul setelah dokter menyimpan pemeriksaan.</p></div><?php endif; ?>
        <?php foreach ($belum as $d): $t = tagihan((int) $d['id']); $i = (int) $d['id']; ?>
            <form method="post" class="form panel blok-bawah">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>"><input type="hidden" name="total" value="<?= $t['total'] ?>">
                <h3><?= e(kode_antrian($d['poliklinik'], (int) $d['nomor_antrian'])) ?>, <?= e($d['nama']) ?></h3>
                <dl class="rinci">
                    <dt>Konsultasi</dt><dd><?= rupiah($t['biaya_konsultasi']) ?></dd>
                    <dt>Tindakan</dt><dd><?= rupiah($t['biaya_tindakan']) ?></dd>
                    <dt>Obat</dt><dd><?= rupiah($t['biaya_obat']) ?></dd>
                    <dt>Penunjang</dt><dd><?= rupiah($t['biaya_penunjang']) ?></dd>
                    <dt>Total</dt><dd><strong><?= rupiah($t['total']) ?></strong></dd>
                </dl>
                <?php if ($d['penjamin'] !== 'umum'): ?>
                    <p><?= e(PENJAMIN[$d['penjamin']]) ?>, SEP <?= e($d['sep']) ?>. Pasien tidak membayar.</p>
                    <input type="hidden" name="metode" value="penjamin">
                <?php else: ?>
                <div class="dua">
                    <div><label for="metode<?= $i ?>">Metode</label><select id="metode<?= $i ?>" name="metode"><?php foreach (array_diff_key(METODE, ['penjamin' => 1]) as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></div>
                    <div><label for="diterima<?= $i ?>">Uang diterima (tunai)</label><input type="number" id="diterima<?= $i ?>" name="diterima" min="0"></div>
                </div>
                <?php endif; ?>
                <button type="submit" class="btn">Catat lunas</button>
            </form>
        <?php endforeach; ?>
    </section>
    <?php if ($lunas): ?>
    <section class="blok">
        <h2>Lunas hari ini</h2>
        <div class="tabel" tabindex="0" role="region" aria-label="Lunas hari ini"><table>
            <thead><tr><th scope="col">Pasien</th><th scope="col">Total</th><th scope="col">Metode</th><th scope="col">Struk</th></tr></thead>
            <tbody><?php foreach ($lunas as $l): ?><tr><td><?= e($l['nama']) ?></td><td><?= rupiah((int) $l['total']) ?></td><td><?= e(METODE[$l['metode']]) ?></td><td><a href="../Cetak/cetak.php?jenis=struk&amp;id=<?= (int) $l['id'] ?>">Cetak struk <?= e($l['nama']) ?></a></td></tr><?php endforeach; ?></tbody>
        </table></div>
    </section>
    <?php endif; ?>
</div>
<?php halaman_akhir(); ?>
