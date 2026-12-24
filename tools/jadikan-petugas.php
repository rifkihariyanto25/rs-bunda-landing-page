<?php
// Jalankan dari terminal: php tools/jadikan-petugas.php email@contoh.com
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../Source/includes/app.php';

$email = $argv[1] ?? '';
$user = mysqli_fetch_row(mysqli_execute_query(db(), 'SELECT id FROM tbl_user WHERE email = ?', [$email]));
if (!$user) {
    fwrite(STDERR, "Akun tidak ditemukan. Daftarkan akun lewat situs terlebih dahulu.\n");
    exit(1);
}
mysqli_execute_query(db(), "UPDATE tbl_user SET peran = 'petugas' WHERE id = ?", [$user[0]]);
echo "Akun $email sekarang berperan sebagai petugas.\n";
