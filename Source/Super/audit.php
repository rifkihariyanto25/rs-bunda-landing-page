<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_superadmin();

$cari = ambil('cari');
$tanggal = tanggal_valid(ambil('tanggal')) ? ambil('tanggal') : date('Y-m-d');
$pola = '%' . addcslashes($cari, '%_\\') . '%';
$daftar = semua('SELECT * FROM tbl_audit WHERE DATE(waktu) = ? AND (nama LIKE ? OR aksi LIKE ? OR detail LIKE ?) ORDER BY id DESC LIMIT 300',
    [$tanggal, $pola, $pola, $pola]);

halaman_awal('Catatan audit', 'audit');
?>
<div class="wadah">
    <h1>Catatan audit</h1>
    <form method="get" class="saring">
        <label>Tanggal <input type="date" name="tanggal" value="<?= e($tanggal) ?>"></label>
        <label>Cari <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Nama, aksi, atau detail"></label>
        <button type="submit" class="btn btn-garis">Tampilkan</button>
    </form>
    <form method="post" action="backup.php" class="blok-bawah"><?= csrf_field() ?><button type="submit" class="btn">Unduh backup database</button></form>
<?php if (!$daftar): ?><div class="kosong"><p>Tidak ada aktivitas yang cocok.</p></div>
<?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Catatan audit"><table>
        <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Detail</th><th scope="col">Alamat IP</th></tr></thead>
        <tbody><?php foreach ($daftar as $a): ?><tr><td><?= e($a['waktu']) ?></td><td><?= e($a['nama']) ?></td><td><?= e($a['aksi']) ?></td><td><?= e($a['detail']) ?></td><td><?= e($a['ip']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
