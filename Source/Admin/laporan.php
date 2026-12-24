<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_petugas();

$dari = tanggal_valid(ambil('dari')) ? ambil('dari') : date('Y-m-01');
$sampai = tanggal_valid(ambil('sampai')) ? ambil('sampai') : date('Y-m-d');

if (ambil('unduh') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $dari . '-' . $sampai . '.csv"');
    $keluar = fopen('php://output', 'w');
    fputcsv($keluar, ['Tanggal', 'Poliklinik', 'Antrian', 'Dokter', 'Nama', 'Rekam medik', 'Jenis', 'Status'], ',', '"', '');
    foreach (semua('SELECT * FROM tbl_pendaftaran WHERE tanggal_layanan BETWEEN ? AND ? ORDER BY tanggal_layanan, poliklinik, nomor_antrian', [$dari, $sampai]) as $d) {
        fputcsv($keluar, array_map('sel_csv', [$d['tanggal_layanan'], $d['poliklinik'], kode_antrian($d['poliklinik'], (int) $d['nomor_antrian']),
            $d['dokter'], $d['nama'], $d['rekam_medik'], $d['jenis_pendaftaran'], STATUS[$d['status']]]), ',', '"', '');
    }
    exit;
}

$rekap = semua(
    "SELECT poliklinik, COUNT(*) AS total, SUM(status = 'selesai') AS selesai, SUM(status = 'tidak_hadir') AS tidak_hadir,
            SUM(status = 'batal') AS batal, SUM(status IN ('menunggu', 'dipanggil')) AS aktif
     FROM tbl_pendaftaran WHERE tanggal_layanan BETWEEN ? AND ? GROUP BY poliklinik ORDER BY total DESC",
    [$dari, $sampai]
);

$uang = semua(
    'SELECT metode, COUNT(*) AS n, SUM(total) AS total FROM
        (SELECT metode, total, dibayar FROM tbl_pembayaran UNION ALL SELECT metode, total, dibayar FROM tbl_rawat UNION ALL SELECT metode, total, dibayar FROM tbl_igd) t
     WHERE DATE(dibayar) BETWEEN ? AND ? GROUP BY metode', [$dari, $sampai]
);
$beli = (int) baris('SELECT COALESCE(SUM(jumlah * harga_beli), 0) AS n FROM tbl_obat_masuk WHERE DATE(waktu) BETWEEN ? AND ?', [$dari, $sampai])['n'];

halaman_awal('Laporan', 'laporan');
?>
<div class="wadah">
    <h1>Laporan kunjungan</h1>
    <form method="get" class="saring">
        <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
        <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
        <button type="submit" class="btn btn-garis">Tampilkan</button>
        <button type="submit" class="btn" name="unduh" value="csv">Unduh CSV</button>
    </form>
<?php if (!$rekap): ?>
    <div class="kosong"><p>Tidak ada pendaftaran pada rentang tanggal ini.</p></div>
<?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Rekap per poliklinik">
        <table>
            <thead><tr><th scope="col">Poliklinik</th><th scope="col">Total</th><th scope="col">Selesai</th><th scope="col">Tidak hadir</th><th scope="col">Batal</th><th scope="col">Masih aktif</th></tr></thead>
            <tbody>
            <?php foreach ($rekap as $r): ?>
                <tr><td><?= e($r['poliklinik']) ?></td><td><?= (int) $r['total'] ?></td><td><?= (int) $r['selesai'] ?></td><td><?= (int) $r['tidak_hadir'] ?></td><td><?= (int) $r['batal'] ?></td><td><?= (int) $r['aktif'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php if ($uang): ?>
    <section class="blok">
        <h2>Penerimaan rawat jalan, IGD, dan rawat inap</h2>
        <dl class="rinci">
            <?php foreach ($uang as $u): ?><dt><?= e(METODE[$u['metode']]) ?> (<?= (int) $u['n'] ?> transaksi)</dt><dd><?= rupiah((int) $u['total']) ?></dd><?php endforeach; ?>
            <dt>Total</dt><dd><strong><?= rupiah((int) array_sum(array_column($uang, 'total'))) ?></strong></dd>
        </dl>
    </section>
<?php endif; ?>
<?php if ($beli): ?><section class="blok"><h2>Pembelian obat</h2><p><?= rupiah($beli) ?></p></section><?php endif; ?>
</div>
<?php halaman_akhir(); ?>
