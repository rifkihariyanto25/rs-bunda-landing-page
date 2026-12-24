<?php
require_once __DIR__ . '/app.php';

// Dipakai halaman yang berada satu tingkat di bawah folder Source/.
function halaman_awal(string $judul, string $aktif = ''): void
{
    $menu = [
        'beranda' => ['../Beranda/index.html', 'Beranda'],
        'pendaftaran' => ['../Pendaftaran/formpendaftaran.php', 'Pendaftaran Online'],
        'informasi' => ['../Informasi-page/informasi.php', 'Informasi Antrian'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | RSU Bunda</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/app.css">
</head>
<body>
<header class="kepala">
    <a class="logo" href="../Beranda/index.html">RSU <span>Bunda</span></a>
    <nav>
        <?php foreach ($menu as $kunci => [$url, $label]): ?>
            <a href="<?= $url ?>"<?= $kunci === $aktif ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <form method="post" action="../Login-register-form/logout.php">
                <?= csrf_field() ?><button type="submit">Keluar</button>
            </form>
        <?php else: ?>
            <a href="../Login-register-form/login.php"<?= $aktif === 'login' ? ' class="active"' : '' ?>>Masuk</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php if ($pesan = flash()): ?><p class="notice" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php
}

function halaman_akhir(): void
{
    echo "</main>\n<footer>&copy; RSUBunda.com 2024 - 2028</footer>\n</body>\n</html>\n";
}
