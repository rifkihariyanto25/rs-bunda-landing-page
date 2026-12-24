<?php
require_once __DIR__ . '/../includes/app.php';
wajib_superadmin();
cek_csrf();
catat('backup database');

// Berkas ini memuat data pasien dan hash password. Simpan di tempat yang aman.
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="backup-dbbunda-' . date('Ymd-His') . '.sql"');
echo "-- Impor ke database kosong.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n";
foreach (mysqli_fetch_all(mysqli_query(db(), 'SHOW TABLES')) as [$tabel]) {
    echo "\nDROP TABLE IF EXISTS `$tabel`;\n" . mysqli_fetch_row(mysqli_query(db(), "SHOW CREATE TABLE `$tabel`"))[1] . ";\n";
    foreach (mysqli_query(db(), "SELECT * FROM `$tabel`") as $baris) {
        $nilai = array_map(fn ($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string(db(), (string) $v) . "'", $baris);
        echo "INSERT INTO `$tabel` (`" . implode('`, `', array_keys($baris)) . '`) VALUES (' . implode(', ', $nilai) . ");\n";
    }
}
echo "\nSET FOREIGN_KEY_CHECKS = 1;\n";
