<?php
// Membuat akun untuk setiap dokter aktif yang belum memiliki akun.
// Jalankan dari terminal: php tools/buat-akun-dokter.php
// Password acak ditampilkan satu kali. Catat, lalu minta dokter menggantinya.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../Source/includes/app.php';

$dokter = semua('SELECT id, nama FROM tbl_dokter WHERE aktif = 1 AND user_id IS NULL ORDER BY id');
if (!$dokter) {
    echo "Semua dokter aktif sudah memiliki akun.\n";
    exit;
}
foreach ($dokter as $d) {
    $email = 'dokter' . $d['id'] . '@rsbunda.local';
    $sandi = bin2hex(random_bytes(5));
    if (baris('SELECT 1 AS a FROM tbl_user WHERE email = ?', [$email])) {
        echo "Lewati {$d['nama']}: $email sudah dipakai. Hubungkan lewat menu Pengguna.\n";
        continue;
    }
    mysqli_execute_query(db(), "INSERT INTO tbl_user (fullname, email, telepon, password, peran) VALUES (?, ?, '', ?, 'dokter')",
        [$d['nama'], $email, password_hash($sandi, PASSWORD_DEFAULT)]);
    mysqli_execute_query(db(), 'UPDATE tbl_dokter SET user_id = ? WHERE id = ?', [mysqli_insert_id(db()), $d['id']]);
    echo "{$d['nama']} | $email | $sandi\n";
}
