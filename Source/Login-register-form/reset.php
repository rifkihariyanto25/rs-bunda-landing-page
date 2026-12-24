<?php
require_once __DIR__ . '/../includes/layout.php';
header('Referrer-Policy: no-referrer');
$token = ambil('token');
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        reset_password($token, (string) ($_POST['baru'] ?? ''), (string) ($_POST['ulang'] ?? ''));
        flash('Password diganti. Silakan masuk.');
        redirect('login.php');
    } catch (AturanDilanggar $ex) {
        $err = $ex->getMessage();
    }
}

halaman_awal('Password baru', 'login');
?>
<form method="post" class="form panel sempit">
    <h1>Password baru</h1>
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="error" role="alert"><?= e($err) ?></p><?php endif; ?>
    <?php if (user_reset($token)): ?>
        <label for="baru">Password baru (minimal 8 huruf atau angka)</label>
        <input type="password" data-password id="baru" name="baru" minlength="8" required autocomplete="new-password">
        <label for="ulang">Ketik password sekali lagi</label>
        <input type="password" data-password id="ulang" name="ulang" minlength="8" required autocomplete="new-password">
        <label class="pilihan" hidden><input type="checkbox" data-lihat-password> Tampilkan password</label>
        <button type="submit" class="btn">Simpan password</button>
    <?php else: ?>
        <p>Tautan sudah tidak berlaku.</p>
        <p><a class="btn" href="lupa.php">Minta tautan baru</a></p>
    <?php endif; ?>
</form>
<?php halaman_akhir(); ?>
