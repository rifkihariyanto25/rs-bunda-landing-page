<?php
require_once __DIR__ . '/app.php';

// Semua halaman berada satu tingkat di bawah folder Source/.
function halaman_awal(string $judul, string $aktif = ''): void
{
    $user = pengguna();
    // Menu dikelompokkan: judul kelompok => [kunci => [url, label]].
    $peran = $user['peran'] ?? 'pasien';
    $menu = ['Utama' => []];
    if ($user) {
        $menu['Utama']['dasbor'] = ['../Dasbor/index.php', 'Dashboard'];
    }
    $menu['Utama']['beranda'] = ['../Beranda/index.php', 'Beranda'];
    $menu['Utama']['jadwal'] = ['../Jadwal/jadwal.php', 'Dokter'];
    if ($peran === 'pasien') {
        $menu['Utama']['pendaftaran'] = ['../Pendaftaran/formpendaftaran.php', 'Daftar berobat'];
        $menu['Utama']['informasi'] = ['../Informasi-page/informasi.php', 'Antrian saya'];
    }
    if (petugas($user)) {
        $menu['Rawat jalan']['petugas'] = ['../Admin/antrian.php', 'Antrian'];
        $menu['Rawat jalan']['pendaftaran'] = ['../Pendaftaran/formpendaftaran.php', 'Daftar di loket'];
        $menu['Rawat jalan']['informasi'] = ['../Informasi-page/informasi.php', 'Karcis loket'];
    }
    if ($peran === 'dokter') {
        $menu['Rawat jalan']['periksa'] = ['../Dokter/antrian.php', 'Pasien saya'];
    }
    if ($peran === 'perawat' || adalah_admin($user)) {
        $menu['Rawat jalan']['triase'] = ['../Perawat/triase.php', 'Triase'];
    }
    if (in_array($peran, ['perawat', 'dokter', 'petugas'], true) || adalah_admin($user)) {
        $menu['Perawatan']['igd'] = ['../IGD/igd.php', 'IGD'];
        $menu['Perawatan']['inap'] = ['../Inap/inap.php', 'Rawat inap'];
        $menu['Perawatan']['operasi'] = ['../Operasi/operasi.php', 'Operasi'];
    }
    if ($peran === 'lab' || adalah_admin($user)) {
        $menu['Penunjang']['penunjang'] = ['../Penunjang/penunjang.php', 'Lab dan radiologi'];
    }
    if ($peran === 'apoteker' || adalah_admin($user)) {
        $menu['Penunjang']['farmasi'] = ['../Farmasi/farmasi.php', 'Farmasi'];
    }
    if ($peran === 'kasir' || adalah_admin($user)) {
        $menu['Keuangan']['kasir'] = ['../Kasir/kasir.php', 'Kasir'];
        $menu['Keuangan']['tagihan_inap'] = ['../Kasir/inap.php', 'Tagihan inap'];
    }
    if (petugas($user)) {
        $menu['Pengelolaan']['laporan'] = ['../Admin/laporan.php', 'Laporan'];
    }
    if (adalah_admin($user)) {
        $menu['Pengelolaan']['master'] = ['../Admin/jadwal.php', 'Kelola jadwal'];
        $menu['Pengelolaan']['pengguna'] = ['../Admin/pengguna.php', 'Pengguna'];
    }
    if ($peran === 'superadmin') {
        $menu['Pengelolaan']['audit'] = ['../Super/audit.php', 'Audit'];
    }
    if ($user) {
        $baru = jumlah_notifikasi((int) $user['id']);
        $menu['Akun']['notifikasi'] = ['../Akun/notifikasi.php', 'Notifikasi' . ($baru ? " ($baru)" : '')];
        $menu['Akun']['akun'] = ['../Akun/profil.php', 'Profil'];
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | RSU Bunda</title>
    <link rel="stylesheet" href="../assets/app.css">
    <script src="../assets/app.js" defer></script>
</head>
<body<?= $user ? ' class="app"' : '' ?>>
<a class="lompat" href="#isi">Lompat ke isi</a>
<header class="kepala">
    <div class="wadah">
        <a class="logo" href="../Beranda/index.php">RSU Bunda <small>Purwokerto</small></a>
        <button type="button" class="tombol-menu" aria-controls="menu" aria-expanded="false" hidden>Menu</button>
        <nav id="menu" aria-label="Utama">
            <?php foreach ($menu as $kelompok => $isi): ?>
                <?php if ($user): ?><p class="kelompok"><?= $kelompok ?></p><?php endif; ?>
                <?php foreach ($isi as $kunci => [$url, $label]): ?>
                    <a href="<?= $url ?>"<?= $kunci === $aktif ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if ($user): ?>
                <form method="post" action="../Login-register-form/logout.php">
                    <?= csrf_field() ?><button type="submit">Keluar</button>
                </form>
            <?php else: ?>
                <a href="../Login-register-form/login.php"<?= $aktif === 'login' ? ' aria-current="page"' : '' ?>>Masuk</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="isi"<?= $aktif === 'beranda' ? ' class="beranda"' : '' ?>>
    <?php if ($pesan = flash()): ?><div class="wadah"><p class="notice" role="status"><?= e($pesan) ?></p></div><?php endif; ?>
    <?php
}

function halaman_akhir(): void
{
    ?>
</main>
<footer class="kaki">
    <div class="wadah">
        <p class="logo">RSU Bunda <small>Purwokerto</small></p>
        <p>Selalu berusaha memberikan pelayanan terbaik.</p>
        <p>&copy; RSUBunda.com 2024 sampai 2028</p>
    </div>
</footer>
</body>
</html>
    <?php
}
