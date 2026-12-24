<?php
require_once __DIR__ . '/../includes/layout.php';

$terkirim = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    minta_reset(input('email'));
    // Jawaban selalu sama agar orang lain tidak dapat menebak email terdaftar.
    $terkirim = true;
}

halaman_awal('Lupa password', 'login');
?>
<form method="post" class="form panel sempit">
    <h1>Lupa password</h1>
    <?= csrf_field() ?>
    <?php if ($terkirim): ?>
        <p class="notice" role="status">Jika email terdaftar, tautan sudah dikirim dan berlaku 30 menit.</p>
    <?php endif; ?>
    <p>Simulasi: email tidak benar-benar terkirim. Minta bantuan petugas rumah sakit untuk membuka tautannya.</p>
    <label for="email">Email akun Anda</label>
    <input type="email" id="email" name="email" required autocomplete="email">
    <button type="submit" class="btn">Kirim tautan</button>
    <p><a href="login.php">Kembali ke halaman masuk</a></p>
</form>
<?php halaman_akhir(); ?>
