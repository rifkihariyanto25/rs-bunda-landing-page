<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

// Setiap pengguna hanya dapat melihat pendaftarannya sendiri.
$daftar = mysqli_fetch_all(mysqli_execute_query(db(),
    'SELECT * FROM tbl_pendaftaran WHERE user_id = ? ORDER BY tanggal_layanan DESC, id DESC', [$_SESSION['user_id']]), MYSQLI_ASSOC);

$dipilih = $daftar[0] ?? null;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
foreach ($daftar as $d) {
    if ((int) $d['id'] === $id) {
        $dipilih = $d;
    }
}
$nomor = fn (array $d) => (POLIKLINIK[$d['poliklinik']] ?? '') . str_pad($d['nomor_antrian'], 2, '0', STR_PAD_LEFT);

halaman_awal('Informasi Antrian', 'informasi');
?>
<h1>Informasi Antrian</h1>
<?php if (!$dipilih): ?>
    <div class="kartu">
        <p>Anda belum memiliki pendaftaran.</p>
        <a class="btn" href="../Pendaftaran/formpendaftaran.php">Daftar Sekarang</a>
    </div>
<?php else: ?>
    <div class="dua-kolom">
        <div class="kartu antrian">
            <h2>Antrian Anda</h2>
            <div class="nomor"><?= e($nomor($dipilih)) ?></div>
            <p><?= e($dipilih['poliklinik']) ?>, <?= e(format_tanggal($dipilih['tanggal_layanan'])) ?></p>
        </div>
        <div class="kartu">
            <h2>Data Pendaftar</h2>
            <dl>
                <dt>Nama</dt><dd><?= e($dipilih['nama']) ?></dd>
                <dt>No. Rekam Medik</dt><dd><?= e($dipilih['rekam_medik'] ?: '-') ?></dd>
                <dt>Tanggal Lahir</dt><dd><?= e(format_tanggal($dipilih['tanggal_lahir'])) ?></dd>
                <dt>No. Handphone</dt><dd><?= e($dipilih['telepon']) ?></dd>
                <dt>Alamat</dt><dd><?= e($dipilih['alamat']) ?></dd>
            </dl>
        </div>
    </div>
    <div class="tabel kartu">
        <h2>Riwayat Pendaftaran</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>Poliklinik</th><th>Antrian</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): ?>
                <tr>
                    <td><?= e(format_tanggal($d['tanggal_layanan'])) ?></td>
                    <td><?= e($d['poliklinik']) ?></td>
                    <td><?= e($nomor($d)) ?></td>
                    <td><a href="?id=<?= (int) $d['id'] ?>">Lihat</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php halaman_akhir(); ?>
