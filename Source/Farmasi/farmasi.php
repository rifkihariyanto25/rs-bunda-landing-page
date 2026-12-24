<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_peran('apoteker');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        if (input('aksi') === 'masuk') {
            obat_masuk((int) input('obat_id'), (int) input('jumlah'), (int) input('harga_beli'), input('kedaluwarsa'), input('pemasok'));
            flash('Penerimaan obat dicatat dan stok ditambah.');
        } elseif (input('aksi') === 'serahkan') {
            serahkan_obat((int) input('id'));
            flash('Obat diserahkan dan stok diperbarui.');
        } else {
            $nama = input('nama');
            $satuan = input('satuan');
            $harga = input('harga');
            $stok = input('stok');
            if (!ctype_digit($harga) || !ctype_digit($stok) || (int) $harga > 100000000 || (int) $stok > 1000000) {
                throw new AturanDilanggar('Harga dan stok berupa angka tanpa titik.');
            }
            if (input('aksi') === 'ubah') {
                mysqli_execute_query(db(), 'UPDATE tbl_obat SET harga = ?, stok = ? WHERE id = ?', [(int) $harga, (int) $stok, (int) input('id')]);
            } elseif ($nama === '' || mb_strlen($nama) > 100 || $satuan === '' || mb_strlen($satuan) > 20) {
                throw new AturanDilanggar('Isi nama dan satuan obat.');
            } else {
                mysqli_execute_query(db(), 'INSERT IGNORE INTO tbl_obat (nama, satuan, harga, stok) VALUES (?, ?, ?, ?)', [$nama, $satuan, (int) $harga, (int) $stok]);
            }
            flash('Data obat disimpan.');
        }
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
    redirect('farmasi.php');
}

$antre = semua('SELECT m.id, x.id AS pendaftaran_id, x.nama, b.id AS lunas FROM tbl_pemeriksaan m
                JOIN tbl_pendaftaran x ON x.id = m.pendaftaran_id
                LEFT JOIN tbl_pembayaran b ON b.pendaftaran_id = x.id
                WHERE m.obat_diserahkan IS NULL AND EXISTS (SELECT 1 FROM tbl_resep r WHERE r.pemeriksaan_id = m.id) ORDER BY m.id');
$obat = semua('SELECT * FROM tbl_obat ORDER BY nama');

halaman_awal('Farmasi', 'farmasi');
?>
<div class="wadah">
    <h1>Farmasi</h1>
    <section class="blok">
        <h2>Resep yang belum diserahkan</h2>
        <?php if (!$antre): ?><div class="kosong"><p>Tidak ada resep yang menunggu.</p></div><?php endif; ?>
        <?php foreach ($antre as $a): ?>
            <div class="panel blok-bawah">
                <h3><?= e($a['nama']) ?></h3>
                <ul><?php foreach (rincian_resep((int) $a['id']) as $r): ?><li><?= e($r['nama_obat']) ?>, <?= (int) $r['jumlah'] ?> <?= e($r['satuan']) ?>, <?= e($r['aturan_pakai']) ?></li><?php endforeach; ?></ul>
                <div class="aksi">
                    <a class="btn btn-kecil btn-garis" href="../Cetak/cetak.php?jenis=resep&amp;id=<?= (int) $a['pendaftaran_id'] ?>">Cetak resep</a>
                    <?php if ($a['lunas']): ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="serahkan"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-kecil">Serahkan obat</button></form>
                    <?php else: ?><span>Belum dibayar di kasir.</span><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="blok">
        <h2>Penerimaan obat</h2>
        <?php if ($obat): ?>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="masuk">
            <label>Obat <select name="obat_id"><?php foreach ($obat as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['nama']) ?></option><?php endforeach; ?></select></label>
            <label>Jumlah <input type="number" name="jumlah" min="1" required></label>
            <label>Harga beli satuan <input type="number" name="harga_beli" min="0" required></label>
            <label>Kedaluwarsa <input type="date" name="kedaluwarsa" min="<?= date('Y-m-d') ?>" required></label>
            <label>Pemasok <input type="text" name="pemasok" maxlength="100" required></label>
            <button type="submit" class="btn">Catat penerimaan</button>
        </form>
        <?php endif; ?>
        <?php if ($dekat = semua('SELECT m.kedaluwarsa, m.jumlah, o.nama FROM tbl_obat_masuk m JOIN tbl_obat o ON o.id = m.obat_id WHERE m.kedaluwarsa <= CURDATE() + INTERVAL 90 DAY ORDER BY m.kedaluwarsa')): ?>
            <p class="notice peringatan">Penerimaan yang kedaluwarsa dalam 90 hari. Periksa stok fisiknya:</p>
            <ul><?php foreach ($dekat as $x): ?><li><?= e($x['nama']) ?>, diterima <?= (int) $x['jumlah'] ?>, kedaluwarsa <?= e(format_tanggal($x['kedaluwarsa'])) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section>
    <section class="blok">
        <h2>Data obat</h2>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
            <label>Nama obat <input type="text" name="nama" maxlength="100" required></label>
            <label>Satuan <input type="text" name="satuan" maxlength="20" required></label>
            <label>Harga (Rp) <input type="number" name="harga" min="0" required></label>
            <label>Stok <input type="number" name="stok" min="0" required></label>
            <button type="submit" class="btn">Tambah obat</button>
        </form>
        <?php if ($obat): ?>
        <div class="tabel" tabindex="0" role="region" aria-label="Data obat"><table>
            <thead><tr><th scope="col">Nama</th><th scope="col">Satuan</th><th scope="col">Harga dan stok</th></tr></thead>
            <tbody><?php foreach ($obat as $o): ?><tr><td><?= e($o['nama']) ?></td><td><?= e($o['satuan']) ?></td><td>
                <form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                    <input type="number" name="harga" min="0" value="<?= (int) $o['harga'] ?>" class="input-kecil" aria-label="Harga <?= e($o['nama']) ?>">
                    <input type="number" name="stok" min="0" value="<?= (int) $o['stok'] ?>" class="input-kecil" aria-label="Stok <?= e($o['nama']) ?>">
                    <button type="submit" class="btn btn-kecil btn-garis">Simpan</button></form>
            </td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
    </section>
</div>
<?php halaman_akhir(); ?>
