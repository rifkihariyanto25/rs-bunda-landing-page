<?php
require_once __DIR__ . '/../includes/layout.php';

if (pengguna()) {
    redirect('../Dasbor/index.php');
}

$email = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = input('email');
    $user = mysqli_fetch_assoc(mysqli_execute_query(db(), 'SELECT id, password, peran FROM tbl_user WHERE email = ? AND aktif = 1', [$email]));

    if (login_diblokir($email)) {
        $err = 'Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.';
    } elseif ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password'])) {
        mysqli_execute_query(db(), 'DELETE FROM tbl_percobaan_login WHERE kunci = ?', [kunci_login($email)]);
        masuk((int) $user['id']);
    } else {
        catat_gagal_login($email);
        catat('gagal masuk', $email);
        $err = 'Email atau password salah.';
    }
}

halaman_awal('Masuk', 'login');
?>
<form method="post" class="form panel sempit">
    <h1>Masuk</h1>
    <?= csrf_field() ?>
    <?php if ($err): ?><span class="error" role="alert"><?= e($err) ?></span><?php endif; ?>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($email) ?>">
    <label for="password">Password</label>
    <input type="password" data-password id="password" name="password" required autocomplete="current-password">
    <label class="pilihan" hidden><input type="checkbox" data-lihat-password> Tampilkan password</label>
    <button type="submit" class="btn">Masuk</button>
    <p><a href="lupa.php">Lupa password?</a></p>
    <p>Belum punya akun? <a href="register.php">Daftar</a></p>
</form>
<?php halaman_akhir(); ?>
