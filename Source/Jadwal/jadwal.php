<?php
require_once __DIR__ . '/../includes/layout.php';

$jadwal = semua(
    'SELECT p.nama AS poli, d.nama AS dokter, j.hari, j.jam_mulai, j.jam_selesai
     FROM tbl_jadwal j JOIN tbl_dokter d ON d.id = j.dokter_id JOIN tbl_poli p ON p.id = d.poli_id
     WHERE j.aktif = 1 AND d.aktif = 1 AND p.aktif = 1 ORDER BY p.kode, j.hari, j.jam_mulai'
);
$perPoli = [];
foreach ($jadwal as $j) {
    $perPoli[$j['poli']][] = $j;
}
$libur = semua('SELECT tanggal, keterangan FROM tbl_libur WHERE tanggal >= ? ORDER BY tanggal LIMIT 10', [date('Y-m-d')]);

halaman_awal('Jadwal dokter', 'jadwal');
?>
<div class="wadah">
    <h1>Jadwal dokter</h1>
<?php if (!$perPoli): ?>
    <div class="kosong"><p>Jadwal praktik belum diisi. Silakan hubungi loket pendaftaran.</p></div>
<?php endif; ?>
<?php foreach ($perPoli as $poli => $daftar): ?>
    <section class="blok">
        <h2><?= e($poli) ?></h2>
        <div class="tabel" tabindex="0" role="region" aria-label="Jadwal <?= e($poli) ?>">
            <table>
                <thead><tr><th scope="col">Hari</th><th scope="col">Jam praktik</th><th scope="col">Dokter</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $j): ?>
                    <tr><td><?= HARI[$j['hari']] ?></td><td><?= substr($j['jam_mulai'], 0, 5) ?> sampai <?= substr($j['jam_selesai'], 0, 5) ?></td><td><?= e($j['dokter']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p><a href="../Pendaftaran/formpendaftaran.php?poli=<?= e(rawurlencode($poli)) ?>">Daftar ke <?= e($poli) ?></a></p>
    </section>
<?php endforeach; ?>
<?php if ($libur): ?>
    <section class="blok">
        <h2>Hari libur mendatang</h2>
        <dl class="rinci">
            <?php foreach ($libur as $l): ?><dt><?= e(format_tanggal($l['tanggal'])) ?></dt><dd><?= e($l['keterangan']) ?></dd><?php endforeach; ?>
        </dl>
    </section>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
