<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();
$daftar = semua('SELECT * FROM tbl_notifikasi WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$user['id']]);
mysqli_execute_query(db(), 'UPDATE tbl_notifikasi SET dibaca = 1 WHERE user_id = ?', [$user['id']]);
halaman_awal('Pesan', 'notifikasi');
?>
<div class="sedang">
    <h1>Pesan</h1>
    <p class="pengantar">Kabar tentang pendaftaran, panggilan, dan pembayaran Anda.</p>
    <?php if (!$daftar): ?><div class="kosong"><p>Belum ada pesan. Pesan muncul setelah Anda mendaftar berobat.</p></div><?php endif; ?>
    <?php foreach ($daftar as $n): ?>
        <p class="panel blok-bawah"><?= $n['dibaca'] ? '' : '<strong>Baru. </strong>' ?><?= e($n['pesan']) ?><br><small><?= e(waktu_singkat($n['waktu'])) ?></small></p>
    <?php endforeach; ?>
</div>
<?php halaman_akhir(); ?>
