<?php
require_once __DIR__ . '/../includes/layout.php';

$papan = papan_antrian(date('Y-m-d'));
$unggulan = [
    'Medical Check Up' => 'Paket pemeriksaan kesehatan berkala yang komprehensif, ditangani dokter dan tenaga medis kompeten dengan layanan penunjang medis yang lengkap.',
    'PCNL' => 'Percutaneous nephrolithotomy, yaitu prosedur untuk mengangkat batu ginjal yang tidak dapat ditangani dengan metode ESWL.',
    'Hemodialisa' => 'Cuci darah bagi pasien gagal ginjal. Terapi ini membuang sisa metabolisme, menjaga keseimbangan cairan dan elektrolit, serta membantu mengendalikan tekanan darah.',
    'Orthopedi Center' => 'Layanan untuk masalah tulang, sendi, otot, tendon, dan ligamen bersama dokter spesialis orthopedi.',
    'ESWL' => 'Extracorporeal shock wave lithotripsy, yaitu penghancuran batu di ginjal atau saluran kemih tanpa pembedahan.',
];

halaman_awal('Beranda', 'beranda');
?>
<section class="hero">
    <div class="wadah">
        <div>
            <h1>Ambil nomor antrian poliklinik dari rumah</h1>
            <p>RSU Bunda Purwokerto. Pilih poliklinik dan tanggal kunjungan, lalu datang dengan nomor antrian Anda.</p>
            <div class="aksi">
                <a class="btn" href="../Pendaftaran/formpendaftaran.php">Daftar berobat</a>
                <a class="btn btn-garis" href="../Informasi-page/informasi.php">Lihat antrian saya</a>
            </div>
        </div>
        <div class="foto"><img src="../../Assets/images/Intersect.png" width="1440" height="487" alt="Tim bedah sedang bekerja di ruang operasi" fetchpriority="high"></div>
    </div>
</section>

<section class="wadah bagian" aria-labelledby="judul-poli">
    <h2 id="judul-poli">Antrian hari ini</h2>
    <p class="pengantar"><?= e(format_tanggal(date('Y-m-d'))) ?>. Angka besar menunjukkan nomor yang sedang dipanggil. Muat ulang halaman untuk memperbarui.</p>
    <ul class="papan">
        <?php foreach ($papan as $poli => $p): ?>
            <li>
                <h3><?= e($poli) ?></h3>
                <strong<?= $p['dipanggil'] === null ? ' class="belum"' : '' ?>><?= $p['dipanggil'] === null ? 'Belum ada panggilan' : e(kode_antrian($poli, $p['dipanggil'])) ?></strong>
                <span><?= $p['menunggu'] ?> orang menunggu</span>
                <a href="../Pendaftaran/formpendaftaran.php?poli=<?= e(rawurlencode($poli)) ?>">Daftar ke <?= e($poli) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="wadah bagian" aria-labelledby="judul-cara">
    <h2 id="judul-cara">Cara mendaftar</h2>
    <ol class="langkah">
        <li><h3>Buat akun</h3><p>Cukup sekali, dengan nama, email, dan nomor telepon.</p></li>
        <li><h3>Pilih jadwal</h3><p>Tentukan poliklinik, tanggal, dan dokter, paling jauh <?= BATAS_HARI ?> hari ke depan.</p></li>
        <li><h3>Datang dengan nomor antrian</h3><p>Tunjukkan karcis di ponsel atau hasil cetaknya kepada petugas.</p></li>
    </ol>
</section>

<section class="wadah bagian" aria-labelledby="judul-unggulan">
    <h2 id="judul-unggulan">Layanan unggulan</h2>
    <dl class="unggulan">
        <?php foreach ($unggulan as $nama => $uraian): ?>
            <div><dt><?= e($nama) ?></dt><dd><?= e($uraian) ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>

<section class="wadah bagian" aria-labelledby="judul-alasan">
    <h2 id="judul-alasan">Mengapa RSU Bunda</h2>
    <div class="alasan">
        <div><h3>Tenaga medis profesional</h3><p>Lebih dari 20 dokter dan dokter spesialis siap melayani Anda.</p></div>
        <div><h3>Melayani sepenuh hati</h3><p>Seluruh tenaga medis bekerja semaksimal mungkin untuk pasien.</p></div>
        <div><h3>Fasilitas lengkap</h3><p>Fasilitas kesehatan tersedia saat Anda membutuhkannya.</p></div>
    </div>
</section>
<?php halaman_akhir(); ?>
