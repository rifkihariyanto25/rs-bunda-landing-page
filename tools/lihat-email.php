<?php
// Menampilkan tautan reset terbaru, misalnya saat superadmin lupa password.
// Pemakaian: php tools/lihat-email.php email@contoh.com
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../Source/includes/app.php';
$m = baris('SELECT tautan, waktu FROM tbl_email WHERE tujuan = ? ORDER BY id DESC LIMIT 1', [$argv[1] ?? '']);
echo $m ? $m['waktu'] . '  Source/' . substr($m['tautan'], 3) . PHP_EOL : 'Tidak ada email.' . PHP_EOL;
