<?php
require_once __DIR__ . '/app.php';

// Semua halaman berada satu tingkat di bawah folder Source/.
function halaman_awal(string $judul, string $aktif = ''): void
{
    $user = pengguna();
    $menu = ['beranda' => ['../Beranda/index.php', 'Beranda'], 'jadwal' => ['../Jadwal/jadwal.php', 'Dokter']];
    $peran = $user['peran'] ?? 'pasien';
    if (petugas($user)) {
        $menu['petugas'] = ['../Admin/antrian.php', 'Antrian'];
        $menu['pendaftaran'] = ['../Pendaftaran/formpendaftaran.php', 'Daftar di loket'];
        $menu['informasi'] = ['../Informasi-page/informasi.php', 'Karcis loket'];
        $menu['laporan'] = ['../Admin/laporan.php', 'Laporan'];
    }
    if ($peran === 'dokter') {
        $menu['periksa'] = ['../Dokter/antrian.php', 'Pasien saya'];
    }
    if ($peran === 'perawat' || adalah_admin($user)) {
        $menu['triase'] = ['../Perawat/triase.php', 'Triase'];
    }
    if (in_array($peran, ['perawat', 'dokter', 'petugas'], true) || adalah_admin($user)) {
        $menu['igd'] = ['../IGD/igd.php', 'IGD'];
        $menu['inap'] = ['../Inap/inap.php', 'Rawat inap'];
        $menu['operasi'] = ['../Operasi/operasi.php', 'Operasi'];
    }
    if ($peran === 'lab' || adalah_admin($user)) {
        $menu['penunjang'] = ['../Penunjang/penunjang.php', 'Lab dan radiologi'];
    }
    if ($peran === 'kasir' || adalah_admin($user)) {
        $menu['kasir'] = ['../Kasir/kasir.php', 'Kasir'];
        $menu['tagihan_inap'] = ['../Kasir/inap.php', 'Tagihan inap'];
    }
    if ($peran === 'apoteker' || adalah_admin($user)) {
        $menu['farmasi'] = ['../Farmasi/farmasi.php', 'Farmasi'];
    }
    if (adalah_admin($user)) {
        $menu['master'] = ['../Admin/jadwal.php', 'Kelola jadwal'];
        $menu['pengguna'] = ['../Admin/pengguna.php', 'Pengguna'];
    }
    if ($peran === 'superadmin') {
        $menu['audit'] = ['../Super/audit.php', 'Audit'];
    }
    if ($peran === 'pasien') {
        $menu['pendaftaran'] = ['../Pendaftaran/formpendaftaran.php', 'Daftar berobat'];
        $menu['informasi'] = ['../Informasi-page/informasi.php', 'Antrian saya'];
    }
    if ($user) {
        $baru = jumlah_notifikasi((int) $user['id']);
        $menu['notifikasi'] = ['../Akun/notifikasi.php', 'Notifikasi' . ($baru ? " ($baru)" : '')];
        $menu['akun'] = ['../Akun/profil.php', 'Akun'];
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
<body>
<a class="lompat" href="#isi">Lompat ke isi</a>
<header class="kepala<?= count($menu) > 8 ? ' padat' : '' ?>">
    <div class="wadah">
        <a class="logo" href="../Beranda/index.php">RSU Bunda <small>Purwokerto</small></a>
        <button type="button" class="tombol-menu" aria-controls="menu" aria-expanded="false" hidden>Menu</button>
        <nav id="menu" aria-label="Utama">
            <?php foreach ($menu as $kunci => [$url, $label]): ?>
                <a href="<?= $url ?>"<?= $kunci === $aktif ? ' aria-current="page"' : '' ?>><?= $label ?></a>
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
