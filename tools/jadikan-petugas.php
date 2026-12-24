<?php
// Jalankan dari terminal: php tools/jadikan-petugas.php email@contoh.com [petugas|dokter|kasir|apoteker|perawat|lab|admin|superadmin]
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../Source/includes/app.php';

$email = $argv[1] ?? '';
$peran = $argv[2] ?? 'petugas';
if ($peran === 'pasien' || !in_array($peran, PERAN, true)) {
    fwrite(STDERR, "Peran harus petugas, dokter, kasir, apoteker, perawat, lab, admin, atau superadmin.\n");
    exit(1);
}
$user = baris('SELECT id FROM tbl_user WHERE email = ?', [$email]);
if (!$user) {
    fwrite(STDERR, "Akun tidak ditemukan. Daftarkan akun lewat situs terlebih dahulu.\n");
    exit(1);
}
mysqli_execute_query(db(), 'UPDATE tbl_user SET peran = ? WHERE id = ?', [$peran, $user['id']]);
echo "Akun $email sekarang berperan sebagai $peran.\n";
