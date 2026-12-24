<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (input('aksi') === 'profil') {
        $nama = input('fullname');
        $telepon = input('telepon');
        if ($nama === '' || mb_strlen($nama) > 100 || !preg_match('/^\+?[0-9]{8,15}$/', $telepon)) {
            $err['profil'] = 'Isi nama dan nomor telepon (8 sampai 15 angka).';
        } else {
            mysqli_execute_query(db(), 'UPDATE tbl_user SET fullname = ?, telepon = ? WHERE id = ?', [$nama, $telepon, $user['id']]);
            flash('Profil disimpan.');
            redirect('profil.php');
        }
    } else {
        $hash = baris('SELECT password FROM tbl_user WHERE id = ?', [$user['id']])['password'];
        $baru = (string) ($_POST['baru'] ?? '');
        if (!password_verify((string) ($_POST['lama'] ?? ''), $hash)) {
            $err['password'] = 'Password lama salah.';
        } elseif (strlen($baru) < 8 || $baru !== ($_POST['ulang'] ?? '')) {
            $err['password'] = 'Password baru minimal 8 karakter dan konfirmasinya harus sama.';
        } else {
            mysqli_execute_query(db(), 'UPDATE tbl_user SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Password diganti.');
            redirect('profil.php');
        }
    }
}

halaman_awal('Akun', 'akun');
?>
<div class="sempit">
    <h1>Akun</h1>
    <p class="pengantar"><?= e($user['email']) ?></p>
    <form method="post" class="form panel">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
        <h2>Profil</h2>
        <?php if (isset($err['profil'])): ?><p class="error" role="alert"><?= e($err['profil']) ?></p><?php endif; ?>
        <label for="fullname">Nama</label>
        <input type="text" id="fullname" name="fullname" maxlength="100" required value="<?= e($user['fullname']) ?>">
        <label for="telepon">Nomor telepon</label>
        <input type="tel" id="telepon" name="telepon" required value="<?= e($user['telepon']) ?>">
        <button type="submit" class="btn">Simpan profil</button>
    </form>
    <form method="post" class="form panel blok">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
        <h2>Ganti password</h2>
        <?php if (isset($err['password'])): ?><p class="error" role="alert"><?= e($err['password']) ?></p><?php endif; ?>
        <label for="lama">Password lama</label>
        <input type="password" data-password id="lama" name="lama" required autocomplete="current-password">
        <label for="baru">Password baru</label>
        <input type="password" data-password id="baru" name="baru" minlength="8" required autocomplete="new-password">
        <label for="ulang">Ulangi password baru</label>
        <input type="password" data-password id="ulang" name="ulang" minlength="8" required autocomplete="new-password">
        <label class="pilihan" hidden><input type="checkbox" data-lihat-password> Tampilkan password</label>
        <button type="submit" class="btn">Ganti password</button>
    </form>
    <form method="post" action="../Login-register-form/logout.php" class="form blok">
        <?= csrf_field() ?><button type="submit" class="btn btn-garis">Keluar dari akun</button>
    </form>
</div>
<?php halaman_akhir(); ?>
