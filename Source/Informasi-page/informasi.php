<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        batalkan_antrian((int) input('id'), (int) $user['id']);
        flash('Pendaftaran dibatalkan.');
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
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
            <?php if ($dipilih['status'] === 'dipanggil'): ?>
                <p class="giliran">Giliran Anda. Silakan masuk ke <?= e($dipilih['poliklinik']) ?>.</p>
            <?php endif; ?>
            <?php if ($dipilih['status'] === 'menunggu'): ?>
                <?php if ($jam = estimasi_jam($dipilih)): ?><p>Perkiraan dilayani pukul <?= e($jam) ?>. Datang 30 menit lebih awal.</p><?php endif; ?>
                <p class="giliran"><?= $diDepan ? $diDepan . ' orang lagi di depan Anda.' : 'Anda berikutnya.' ?>
                <?php if ($hariIni && $papan['dipanggil'] !== null): ?>Sedang dipanggil: <?= e(kode_antrian($dipilih['poliklinik'], $papan['dipanggil'])) ?>.<?php endif; ?></p>
            <?php endif; ?>
        </div>
        <div class="karcis-bawah">
            <dl class="rinci">
                <dt>Tanggal</dt><dd><?= e(format_tanggal($dipilih['tanggal_layanan'])) ?></dd>
                <dt>Dokter</dt><dd><?= e($dipilih['dokter'] ?: 'Belum ditentukan') ?></dd>
                <dt>Nama</dt><dd><?= e($dipilih['nama']) ?></dd>
                <dt>Tanggal lahir</dt><dd><?= e(format_tanggal($dipilih['tanggal_lahir'])) ?></dd>
                <dt>No. rekam medik</dt><dd><?= e($dipilih['rekam_medik'] ?: 'Belum ada') ?></dd>
                <dt>No. handphone</dt><dd><?= e($dipilih['telepon']) ?></dd>
                <dt>Alamat</dt><dd><?= e($dipilih['alamat']) ?></dd>
            </dl>
        </div>
    </article>
    <div class="aksi tumpuk tanpa-cetak">
        <a class="btn" href="?id=<?= (int) $dipilih['id'] ?>">Perbarui antrian</a>
        <button type="button" class="btn btn-garis" data-cetak hidden>Cetak karcis</button>
        <?php if ($dipilih['status'] === 'menunggu' && $dipilih['tanggal_layanan'] >= date('Y-m-d')): ?>
            <form method="post" data-konfirmasi="Batalkan nomor antrian ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $dipilih['id'] ?>">
                <button type="submit" class="btn btn-garis">Batalkan pendaftaran</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($dipilih['penjamin'] === 'umum' && belum_bayar((int) $dipilih['id'])): ?>
        <p class="aksi tumpuk tanpa-cetak"><a class="btn" href="bayar.php?id=<?= (int) $dipilih['id'] ?>">Bayar online (simulasi)</a></p>
    <?php endif; ?>
    <?php if ($dok = dokumen_tersedia((int) $dipilih['id'])): ?>
        <div class="aksi tumpuk tanpa-cetak">
            <?php foreach ($dok as $jenis => $label): ?>
                <a class="btn btn-garis" href="../Cetak/cetak.php?jenis=<?= $jenis ?>&amp;id=<?= (int) $dipilih['id'] ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="tanpa-cetak bagian" aria-labelledby="judul-riwayat">
        <h2 id="judul-riwayat">Riwayat pendaftaran</h2>
        <ul class="riwayat">
            <?php foreach ($daftar as $d): ?>
                <li><a href="?id=<?= (int) $d['id'] ?>">
                    <strong><?= e(kode_antrian($d['poliklinik'], (int) $d['nomor_antrian'])) ?></strong>
                    <span><?= e($d['poliklinik']) ?>, <?= e($d['nama']) ?><small><?= e(format_tanggal($d['tanggal_layanan'])) ?></small></span>
                    <span class="status status-<?= e($d['status']) ?>"><?= e(STATUS[$d['status']]) ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
