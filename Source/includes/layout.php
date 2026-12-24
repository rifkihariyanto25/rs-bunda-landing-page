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
        $menu['Keuangan']['tagihan_inap'] = ['../Kasir/inap.php', 'Tagihan IGD dan inap'];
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
        $menu['Pengelolaan']['email'] = ['../Super/email.php', 'Email simulasi'];
    }
    if ($user) {
        $baru = jumlah_notifikasi((int) $user['id']);
        $menu['Akun']['notifikasi'] = ['../Akun/notifikasi.php', 'Notifikasi' . ($baru ? " ($baru)" : '')];
        $menu['Akun']['akun'] = ['../Akun/profil.php', 'Profil'];
    }
    // Pasien dan pengunjung memakai tampilan sederhana: huruf besar, menu selalu terlihat.
    $warga = $peran === 'pasien';
    $baru = $user ? jumlah_notifikasi((int) $user['id']) : 0;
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
<body class="<?= $warga ? 'warga' . ($user ? ' pasien' : '') : 'app' ?>">
<a class="lompat" href="#isi">Lompat ke isi</a>
<header class="kepala">
    <div class="wadah">
        <a class="logo" href="../Beranda/index.php">RSU Bunda <small>Purwokerto</small></a>
<?php if ($warga && $user): ?>
        <a class="pesan" href="../Akun/notifikasi.php"<?= $aktif === 'notifikasi' ? ' aria-current="page"' : '' ?>>Pesan<?= $baru ? " <b>$baru</b><span class=\"sr\"> belum dibaca</span>" : '' ?></a>
        <nav class="tab" aria-label="Utama">
            <?php foreach ([
                'dasbor' => ['../Dasbor/index.php', 'Beranda'], 'pendaftaran' => ['../Pendaftaran/formpendaftaran.php', 'Daftar'],
                'informasi' => ['../Informasi-page/informasi.php', 'Antrian'], 'jadwal' => ['../Jadwal/jadwal.php', 'Dokter'],
                'akun' => ['../Akun/profil.php', 'Akun'],
            ] as $kunci => [$url, $label]): ?>
                <a href="<?= $url ?>"<?= $kunci === $aktif ? ' aria-current="page"' : '' ?>><?= ikon($kunci) ?><span><?= $label ?></span></a>
            <?php endforeach; ?>
        </nav>
        <?php elseif ($warga): ?>
        <nav aria-label="Utama">
            <a href="../Beranda/index.php"<?= $aktif === 'beranda' ? ' aria-current="page"' : '' ?>>Beranda</a>
            <a href="../Jadwal/jadwal.php"<?= $aktif === 'jadwal' ? ' aria-current="page"' : '' ?>>Dokter</a>
            <a href="../Login-register-form/login.php"<?= $aktif === 'login' ? ' aria-current="page"' : '' ?>>Masuk</a>
        </nav>
        <?php else: ?>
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
        <?php endif; ?>
    </div>
</header>
<main id="isi"<?= $aktif === 'beranda' ? ' class="beranda"' : '' ?>>
    <?php if ($pesan = flash()): ?><div class="wadah"><p class="notice" role="status"><?= e($pesan) ?></p></div><?php endif; ?>
    <?php
}

// Ikon tab pasien. Bentuk isi penuh agar mudah dikenali semua umur, selalu disertai teks.
function ikon(string $nama): string
{
    $bentuk = [
        'dasbor' => 'M12 3 2 11h3v10h5v-6h4v6h5V11h3z',
        'pendaftaran' => 'M10 3h4v7h7v4h-7v7h-4v-7H3v-4h7z',
        'informasi' => 'M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4z',
        'jadwal' => 'M6 2h3v3h6V2h3v3h3v16H3V5h3zm-1 8v9h14v-9z',
        'akun' => 'M12 3a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9zM3 21c0-4 4-7 9-7s9 3 9 7z',
    ][$nama];
    return '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" fill="currentColor"><path d="' . $bentuk . '"/></svg>';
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
