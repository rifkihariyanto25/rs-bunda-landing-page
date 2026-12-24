<?php
require_once __DIR__ . '/../includes/layout.php';

$data = ['fullname' => '', 'email' => '', 'telepon' => ''];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = input($k);
    }
    $password = (string) ($_POST['password'] ?? '');

    if ($data['fullname'] === '' || mb_strlen($data['fullname']) > 100) {
        $err['fullname'] = 'Isi nama (maksimal 100 karakter).';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) {
        $err['email'] = 'Email tidak valid.';
    } elseif (mysqli_fetch_row(mysqli_execute_query(db(), 'SELECT 1 FROM tbl_user WHERE email = ?', [$data['email']]))) {
        $err['email'] = 'Email sudah digunakan.';
    }
    if (!preg_match('/^\+?[0-9]{8,15}$/', $data['telepon'])) {
        $err['telepon'] = 'Nomor telepon berisi 8 sampai 15 angka.';
    }
    if (strlen($password) < 8) {
        $err['password'] = 'Password minimal 8 karakter.';
    } elseif ($password !== ($_POST['confirmPassword'] ?? '')) {
        $err['confirmPassword'] = 'Konfirmasi password tidak sesuai.';
    }

    if (!$err) {
        mysqli_execute_query(db(), 'INSERT INTO tbl_user (fullname, email, telepon, password) VALUES (?, ?, ?, ?)',
            [$data['fullname'], $data['email'], $data['telepon'], password_hash($password, PASSWORD_DEFAULT)]);
        flash('Akun berhasil dibuat.');
        masuk(mysqli_insert_id(db()));
    }
}

$salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
halaman_awal('Registrasi', 'login');
?>
<form method="post" class="form panel sempit">
    <h1>Buat Akun</h1>
    <?= csrf_field() ?>
    <label for="fullname">Nama</label>
    <input type="text" id="fullname" name="fullname" maxlength="100" required value="<?= e($data['fullname']) ?>">
    <?= $salah('fullname') ?>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required value="<?= e($data['email']) ?>">
    <?= $salah('email') ?>
    <label for="telepon">Nomor telepon</label>
    <input type="tel" id="telepon" name="telepon" required value="<?= e($data['telepon']) ?>">
    <?= $salah('telepon') ?>
    <label for="password">Password (minimal 8 huruf atau angka)</label>
    <input type="password" data-password id="password" name="password" minlength="8" required autocomplete="new-password">
    <?= $salah('password') ?>
    <label for="confirmPassword">Ketik password sekali lagi</label>
    <input type="password" data-password id="confirmPassword" name="confirmPassword" required autocomplete="new-password">
    <?= $salah('confirmPassword') ?>
    <label class="pilihan" hidden><input type="checkbox" data-lihat-password> Tampilkan password</label>
    <button type="submit" class="btn">Buat akun</button>
    <p>Sudah punya akun? <a href="login.php">Masuk</a></p>
</form>
<?php halaman_akhir(); ?>
