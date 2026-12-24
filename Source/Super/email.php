<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();
$daftar = semua('SELECT * FROM tbl_email WHERE waktu > NOW() - INTERVAL 30 MINUTE ORDER BY id DESC LIMIT 50');
halaman_awal('Email simulasi', 'email');
?>
<div class="sedang">
    <h1>Email simulasi</h1>
    <p class="notice peringatan">Tautan ini dapat mengganti password akun. Berikan hanya kepada pemilik email setelah identitasnya dipastikan.</p>
    <?php if (!$daftar): ?><div class="kosong"><p>Tidak ada email dalam 30 menit terakhir.</p></div><?php endif; ?>
    <?php foreach ($daftar as $m): ?>
        <article class="panel blok-bawah">
            <h2><?= e($m['subjek']) ?></h2>
            <p>Kepada <?= e($m['tujuan']) ?>, <?= e(waktu_singkat($m['waktu'])) ?></p>
            <p><a href="<?= e($m['tautan']) ?>">Buka tautan reset</a></p>
        </article>
    <?php endforeach; ?>
</div>
<?php halaman_akhir(); ?>
