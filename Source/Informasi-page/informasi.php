<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    // Hanya antrian milik sendiri yang masih menunggu yang dapat dibatalkan.
    mysqli_execute_query(db(),
        "UPDATE tbl_pendaftaran SET status = 'batal' WHERE id = ? AND user_id = ? AND status = 'menunggu' AND tanggal_layanan >= ?",
        [(int) input('id'), $user['id'], date('Y-m-d')]);
    flash(mysqli_affected_rows(db()) ? 'Pendaftaran dibatalkan.' : 'Pendaftaran ini tidak dapat dibatalkan.');
    redirect('informasi.php');
}

// Setiap pengguna hanya dapat melihat pendaftarannya sendiri.
$daftar = mysqli_fetch_all(mysqli_execute_query(db(),
    'SELECT * FROM tbl_pendaftaran WHERE user_id = ? ORDER BY tanggal_layanan DESC, id DESC', [$user['id']]), MYSQLI_ASSOC);

// Tampilkan yang diminta. Jika tidak ada, jadwal aktif terdekat, lalu yang terbaru.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$dipilih = null;
foreach ($daftar as $d) {
    if ((int) $d['id'] === $id) {
        $dipilih = $d;
        break;
    }
    if (in_array($d['status'], ['menunggu', 'dipanggil'], true) && $d['tanggal_layanan'] >= date('Y-m-d')) {
        $dipilih = $d;
    }
}
$dipilih ??= $daftar[0] ?? null;

halaman_awal('Antrian saya', 'informasi');
?>
<div class="sedang">
    <h1>Antrian saya</h1>
<?php if (!$dipilih): ?>
    <div class="kosong">
        <p>Anda belum memiliki nomor antrian. Pilih poliklinik dan tanggal untuk mendapatkannya.</p>
        <a class="btn" href="../Pendaftaran/formpendaftaran.php">Daftar berobat</a>
    </div>
<?php else:
    $hariIni = $dipilih['tanggal_layanan'] === date('Y-m-d');
    $papan = papan_antrian($dipilih['tanggal_layanan'])[$dipilih['poliklinik']] ?? ['dipanggil' => null];
    $diDepan = (int) mysqli_fetch_row(mysqli_execute_query(db(),
        "SELECT COUNT(*) FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ? AND status = 'menunggu' AND nomor_antrian < ?",
        [$dipilih['tanggal_layanan'], $dipilih['poliklinik'], $dipilih['nomor_antrian']]))[0];
?>
    <article class="karcis" aria-label="Karcis antrian">
        <div class="karcis-atas">
            <p><?= e($dipilih['poliklinik']) ?></p>
            <p class="karcis-nomor"><?= e(kode_antrian($dipilih['poliklinik'], (int) $dipilih['nomor_antrian'])) ?></p>
            <span class="status status-<?= e($dipilih['status']) ?>"><?= e(STATUS[$dipilih['status']]) ?></span>
            <?php if ($dipilih['status'] === 'menunggu'): ?>
                <p><?= $diDepan ?> orang menunggu di depan Anda.
                <?php if ($hariIni && $papan['dipanggil'] !== null): ?>Sedang dipanggil: <?= e(kode_antrian($dipilih['poliklinik'], $papan['dipanggil'])) ?>.<?php endif; ?></p>
            <?php endif; ?>
        </div>
        <div class="karcis-bawah">
            <dl class="rinci">
                <dt>Tanggal</dt><dd><?= e(format_tanggal($dipilih['tanggal_layanan'])) ?></dd>
                <dt>Nama</dt><dd><?= e($dipilih['nama']) ?></dd>
                <dt>Tanggal lahir</dt><dd><?= e(format_tanggal($dipilih['tanggal_lahir'])) ?></dd>
                <dt>No. rekam medik</dt><dd><?= e($dipilih['rekam_medik'] ?: 'Belum ada') ?></dd>
                <dt>No. handphone</dt><dd><?= e($dipilih['telepon']) ?></dd>
                <dt>Alamat</dt><dd><?= e($dipilih['alamat']) ?></dd>
            </dl>
        </div>
    </article>
    <div class="aksi tanpa-cetak" style="margin-top:20px">
        <button type="button" class="btn" data-cetak hidden>Cetak karcis</button>
        <a class="btn btn-garis" href="?id=<?= (int) $dipilih['id'] ?>">Perbarui status</a>
        <?php if ($dipilih['status'] === 'menunggu' && $dipilih['tanggal_layanan'] >= date('Y-m-d')): ?>
            <form method="post" data-konfirmasi="Batalkan nomor antrian ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $dipilih['id'] ?>">
                <button type="submit" class="btn btn-garis">Batalkan pendaftaran</button>
            </form>
        <?php endif; ?>
    </div>

    <section class="tanpa-cetak bagian" aria-labelledby="judul-riwayat">
        <h2 id="judul-riwayat">Riwayat pendaftaran</h2>
        <div class="tabel" tabindex="0" role="region" aria-labelledby="judul-riwayat">
            <table>
                <thead><tr><th scope="col">Antrian</th><th scope="col">Tanggal</th><th scope="col">Poliklinik</th><th scope="col">Pasien</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $d): ?>
                    <tr>
                        <td><a href="?id=<?= (int) $d['id'] ?>">Karcis <?= e(kode_antrian($d['poliklinik'], (int) $d['nomor_antrian'])) ?></a></td>
                        <td><?= e(format_tanggal($d['tanggal_layanan'])) ?></td>
                        <td><?= e($d['poliklinik']) ?></td>
                        <td><?= e($d['nama']) ?></td>
                        <td><span class="status status-<?= e($d['status']) ?>"><?= e(STATUS[$d['status']]) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
