<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();
$peran = $user['peran'];
$hariIni = date('Y-m-d');
$hitung = fn (string $sql, array $nilai = []): int => (int) baris($sql, $nilai)['n'];

$tugas = []; // [jumlah, keterangan, tautan]
$antrianPoli = $mingguan = [];

if (petugas($user)) {
    $antrianPoli = semua("SELECT poliklinik, SUM(status = 'menunggu') AS menunggu, SUM(status = 'dipanggil') AS dipanggil,
        SUM(status = 'selesai') AS selesai FROM tbl_pendaftaran WHERE tanggal_layanan = ? GROUP BY poliklinik ORDER BY poliklinik", [$hariIni]);
    $per = array_column(semua("SELECT tanggal_layanan AS t, COUNT(*) AS n FROM tbl_pendaftaran
        WHERE status <> 'batal' AND tanggal_layanan BETWEEN ? AND ? GROUP BY tanggal_layanan", [date('Y-m-d', strtotime('-6 days')), $hariIni]), 'n', 't');
    for ($i = 6; $i >= 0; $i--) {
        $t = date('Y-m-d', strtotime("-$i days"));
        $mingguan[$t] = (int) ($per[$t] ?? 0);
    }
    $tugas[] = [$hitung("SELECT COUNT(*) AS n FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND status = 'menunggu'", [$hariIni]), 'pasien menunggu hari ini', '../Admin/antrian.php'];
}
if ($peran === 'dokter' && ($dokter = dokter_dari_akun((int) $user['id']))) {
    $sql = 'SELECT COUNT(*) AS n FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id WHERE j.dokter_id = ? AND x.tanggal_layanan = ? AND x.status = ?';
    foreach (['menunggu' => 'pasien Anda menunggu', 'dipanggil' => 'pasien sedang diperiksa', 'selesai' => 'pasien selesai hari ini'] as $s => $ket) {
        $tugas[] = [$hitung($sql, [$dokter['id'], $hariIni, $s]), $ket, '../Dokter/antrian.php'];
    }
}
if ($peran === 'perawat' || adalah_admin($user)) {
    $tugas[] = [$hitung("SELECT COUNT(*) AS n FROM tbl_pendaftaran x LEFT JOIN tbl_triase t ON t.pendaftaran_id = x.id
        WHERE x.tanggal_layanan = ? AND x.status IN ('menunggu', 'dipanggil') AND t.pendaftaran_id IS NULL", [$hariIni]), 'pasien belum ditriase', '../Perawat/triase.php'];
}
if ($peran === 'perawat' || petugas($user)) {
    $tugas[] = [$hitung("SELECT COUNT(*) AS n FROM tbl_igd WHERE status = 'observasi'"), 'pasien observasi di IGD', '../IGD/igd.php'];
}
if ($peran === 'lab' || adalah_admin($user)) {
    $tugas[] = [$hitung("SELECT (SELECT COUNT(*) FROM tbl_penunjang WHERE selesai IS NULL) + (SELECT COUNT(*) FROM tbl_biaya WHERE kategori = 'penunjang' AND selesai IS NULL) AS n"), 'pemeriksaan menunggu hasil', '../Penunjang/penunjang.php'];
}
if ($peran === 'kasir' || adalah_admin($user)) {
    $tugas[] = [$hitung('SELECT COUNT(*) AS n FROM tbl_pemeriksaan m LEFT JOIN tbl_pembayaran b ON b.pendaftaran_id = m.pendaftaran_id WHERE b.id IS NULL'), 'tagihan rawat jalan belum dibayar', '../Kasir/kasir.php'];
    $tugas[] = [$hitung('SELECT COUNT(*) AS n FROM tbl_rawat WHERE keluar IS NOT NULL AND dibayar IS NULL'), 'tagihan rawat inap belum dibayar', '../Kasir/inap.php'];
    $tugas[] = [$hitung("SELECT COUNT(*) AS n FROM tbl_igd WHERE status IN ('pulang', 'dirujuk') AND dibayar IS NULL AND total IS NOT NULL"), 'tagihan IGD belum dibayar', '../Kasir/inap.php'];
}
if ($peran === 'apoteker' || adalah_admin($user)) {
    $tugas[] = [$hitung('SELECT COUNT(*) AS n FROM tbl_pemeriksaan m WHERE m.obat_diserahkan IS NULL
        AND EXISTS (SELECT 1 FROM tbl_resep r WHERE r.pemeriksaan_id = m.id)'), 'resep menunggu diserahkan', '../Farmasi/farmasi.php'];
    $tugas[] = [$hitung('SELECT COUNT(*) AS n FROM tbl_obat WHERE aktif = 1 AND stok <= 10'), 'obat dengan stok 10 atau kurang', '../Farmasi/farmasi.php'];
}

$penerimaan = ($peran === 'kasir' || adalah_admin($user)) ? $hitung('SELECT COALESCE(SUM(total), 0) AS n FROM
    (SELECT total, dibayar FROM tbl_pembayaran WHERE metode <> \'penjamin\' UNION ALL SELECT total, dibayar FROM tbl_rawat WHERE metode <> \'penjamin\' UNION ALL SELECT total, dibayar FROM tbl_igd WHERE metode <> \'penjamin\') t WHERE DATE(dibayar) = ?', [$hariIni]) : null;
$kamar = ($peran === 'perawat' || petugas($user)) ? [
    $hitung('SELECT COUNT(*) AS n FROM tbl_rawat WHERE keluar IS NULL'),
    $hitung('SELECT COUNT(*) AS n FROM tbl_kamar'),
] : null;

if ($peran === 'pasien') {
    $kunjungan = baris("SELECT * FROM tbl_pendaftaran WHERE user_id = ? AND tanggal_layanan >= ? AND status IN ('menunggu', 'dipanggil')
        ORDER BY tanggal_layanan, id LIMIT 1", [$user['id'], $hariIni]);
    $dipanggil = $kunjungan ? baris("SELECT nomor_antrian FROM tbl_pendaftaran WHERE poliklinik = ? AND tanggal_layanan = ? AND status = 'dipanggil'
        ORDER BY nomor_antrian DESC LIMIT 1", [$kunjungan['poliklinik'], $kunjungan['tanggal_layanan']]) : null;
    $tagihanSaya = semua("SELECT x.id, x.poliklinik FROM tbl_pendaftaran x JOIN tbl_pemeriksaan m ON m.pendaftaran_id = x.id
        LEFT JOIN tbl_pembayaran b ON b.pendaftaran_id = x.id WHERE x.user_id = ? AND x.penjamin = 'umum' AND b.id IS NULL", [$user['id']]);
    $pesan = semua('SELECT pesan, waktu FROM tbl_notifikasi WHERE user_id = ? ORDER BY id DESC LIMIT 2', [$user['id']]);
    $diDepan = $kunjungan ? $hitung("SELECT COUNT(*) AS n FROM tbl_pendaftaran WHERE poliklinik = ? AND tanggal_layanan = ? AND status = 'menunggu' AND nomor_antrian < ?",
        [$kunjungan['poliklinik'], $kunjungan['tanggal_layanan'], $kunjungan['nomor_antrian']]) : 0;
}

usort($tugas, fn ($a, $b) => ($b[0] > 0) <=> ($a[0] > 0));

halaman_awal($peran === 'pasien' ? 'Beranda' : 'Dashboard', 'dasbor');
?>
<div class="<?= $peran === 'pasien' ? 'sedang' : 'wadah' ?>">
    <header class="judul">
        <p class="pengantar"><?= e(format_tanggal($hariIni)) ?></p>
        <h1>Halo, <?= e($user['fullname']) ?></h1>
    </header>

<?php if ($peran === 'pasien'): ?>
    <?php if ($kunjungan): $kode = fn (int $n) => kode_antrian($kunjungan['poliklinik'], $n); ?>
        <section class="kartu tiket">
            <h2>Nomor antrian Anda</h2>
            <p class="besar"><?= e($kode((int) $kunjungan['nomor_antrian'])) ?></p>
            <p><strong><?= e($kunjungan['poliklinik']) ?></strong><br><?= $kunjungan['tanggal_layanan'] === $hariIni ? 'Hari ini' : e(format_tanggal($kunjungan['tanggal_layanan'])) ?></p>
            <p class="giliran"><?= $kunjungan['status'] === 'dipanggil' ? 'Giliran Anda. Silakan masuk.' : ($diDepan ? $diDepan . ' orang lagi di depan Anda.' : 'Anda berikutnya.') ?></p>
            <?php if ($dipanggil && $kunjungan['status'] !== 'dipanggil'): ?><p>Sekarang dipanggil: <strong><?= e($kode((int) $dipanggil['nomor_antrian'])) ?></strong></p><?php endif; ?>
            <p class="aksi tumpuk"><a class="btn" href="../Informasi-page/informasi.php?id=<?= (int) $kunjungan['id'] ?>">Lihat karcis</a></p>
        </section>
    <?php else: ?>
        <section class="kartu tiket">
            <h2>Mau berobat?</h2>
            <p>Ambil nomor antrian dari rumah.</p>
            <p class="aksi tumpuk"><a class="btn" href="../Pendaftaran/formpendaftaran.php">Daftar berobat</a></p>
        </section>
    <?php endif; ?>

    <?php if ($tagihanSaya): ?>
        <section class="kartu blok">
            <h2>Belum dibayar</h2>
            <?php foreach ($tagihanSaya as $t): ?><p class="aksi tumpuk"><a class="btn" href="../Informasi-page/bayar.php?id=<?= (int) $t['id'] ?>">Bayar <?= e($t['poliklinik']) ?>, <?= rupiah(tagihan((int) $t['id'])['total']) ?></a></p><?php endforeach; ?>
        </section>
    <?php endif; ?>

    <nav class="pilihan-besar blok" aria-label="Pilihan lain">
        <?php if ($kunjungan): ?><a href="../Pendaftaran/formpendaftaran.php"><strong>Daftarkan keluarga</strong><span>Ambil nomor untuk orang lain</span></a><?php endif; ?>
        <a href="../Jadwal/jadwal.php"><strong>Jadwal dokter</strong><span>Lihat hari dan jam praktik</span></a>
        <a href="../Informasi-page/informasi.php"><strong>Riwayat saya</strong><span>Karcis, struk, resep, dan hasil</span></a>
    </nav>

    <?php if ($pesan): ?>
        <section class="kartu blok">
            <h2>Pesan terbaru</h2>
            <ul class="daftar"><?php foreach ($pesan as $n): ?><li><?= e($n['pesan']) ?><small><?= e(waktu_singkat($n['waktu'])) ?></small></li><?php endforeach; ?></ul>
            <a href="../Akun/notifikasi.php">Semua pesan</a>
        </section>
    <?php endif; ?>
    <p class="redup blok">Kesulitan memakai aplikasi? Petugas di loket pendaftaran dapat mendaftarkan Anda.</p>

<?php else: ?>
    <?php if ($peran === 'dokter' && empty($dokter)): ?><p class="notice peringatan">Akun ini belum terhubung dengan data dokter. Hubungi admin.</p><?php endif; ?>
    <?php if ($tugas): ?>
        <section aria-labelledby="j-tugas">
            <h2 id="j-tugas">Perlu ditindaklanjuti</h2>
            <ul class="tugas">
                <?php foreach ($tugas as [$n, $ket, $url]): ?>
                    <li><a href="<?= $url ?>"<?= $n ? '' : ' class="nol"' ?>><strong><?= $n ?></strong> <span><?= e($ket) ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($peran === 'dokter' && !empty($dokter)):
        $pasien = semua("SELECT x.nomor_antrian, x.poliklinik, x.nama, x.status FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id
            WHERE j.dokter_id = ? AND x.tanggal_layanan = ? AND x.status <> 'batal' ORDER BY x.nomor_antrian", [$dokter['id'], $hariIni]); ?>
        <section class="kartu blok">
            <h2>Pasien Anda hari ini</h2>
            <?php if (!$pasien): ?><p class="redup">Belum ada pasien terdaftar untuk hari ini.</p><?php else: ?>
            <div class="tabel"><table>
                <thead><tr><th>Antrian</th><th>Pasien</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($pasien as $x): ?>
                    <tr><td><?= e(kode_antrian($x['poliklinik'], (int) $x['nomor_antrian'])) ?></td><td><?= e($x['nama']) ?></td><td><span class="status status-<?= $x['status'] ?>"><?= e(ucfirst(str_replace('_', ' ', $x['status']))) ?></span></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; ?>
            <p class="aksi"><a class="btn" href="../Dokter/antrian.php">Buka antrian pasien</a></p>
        </section>
    <?php endif; ?>

    <?php if (petugas($user)): ?>
        <div class="kisi blok">
            <section class="kartu utama">
                <h2>Antrian per poli hari ini</h2>
                <?php if (!$antrianPoli): ?><p class="redup">Belum ada pendaftaran hari ini.</p><p class="aksi"><a class="btn" href="../Pendaftaran/formpendaftaran.php">Daftarkan pasien</a></p>
                <?php else: ?>
                <div class="tabel"><table>
                    <thead><tr><th>Poli</th><th>Menunggu</th><th>Dipanggil</th><th>Selesai</th></tr></thead>
                    <tbody><?php foreach ($antrianPoli as $a): ?>
                        <tr><td><a href="../Admin/antrian.php?poli=<?= urlencode($a['poliklinik']) ?>"><?= e($a['poliklinik']) ?></a></td><td><?= (int) $a['menunggu'] ?></td><td><?= (int) $a['dipanggil'] ?></td><td><?= (int) $a['selesai'] ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
            </section>
            <section class="kartu">
                <h2>Kunjungan 7 hari terakhir</h2>
                <?php $maks = max(1, ...array_values($mingguan)); ?>
                <ol class="grafik">
                    <?php foreach ($mingguan as $t => $n): ?>
                        <li><span class="sr"><?= e(format_tanggal($t)) ?>: </span><b><?= $n ?></b><i style="height:<?= round($n / $maks * 120) ?>px" aria-hidden="true"></i><small><?= date('d/m', strtotime($t)) ?></small></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        </div>
    <?php endif; ?>

    <?php if ($kamar !== null || $penerimaan !== null): ?>
        <div class="kisi rata blok">
            <?php if ($kamar !== null): ?>
                <section class="kartu">
                    <h2>Tempat tidur</h2>
                    <?php if ($kamar[1]): ?>
                        <p><strong><?= $kamar[0] ?></strong> dari <?= $kamar[1] ?> terisi</p>
                        <progress max="<?= $kamar[1] ?>" value="<?= $kamar[0] ?>" aria-label="Tempat tidur terisi"></progress>
                    <?php else: ?><p class="redup">Belum ada data kamar.</p><?php endif; ?>
                    <a href="../Inap/inap.php">Buka rawat inap</a>
                </section>
            <?php endif; ?>
            <?php if ($penerimaan !== null): ?>
                <section class="kartu">
                    <h2>Penerimaan hari ini</h2>
                    <p class="sedang-angka"><?= rupiah($penerimaan) ?></p>
                    <p class="redup">Rawat jalan, IGD, dan rawat inap, tanpa yang ditanggung penjamin.</p>
                </section>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
