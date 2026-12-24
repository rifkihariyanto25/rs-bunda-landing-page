<?php
require_once __DIR__ . '/../includes/layout.php';

$daftarPoli = nama_poli_aktif();
$pilih = in_array(ambil('poli'), $daftarPoli, true) ? ambil('poli') : '';

// Susun per poliklinik, lalu per dokter.
$perPoli = [];
foreach (semua(
    'SELECT p.nama AS poli, d.id AS dokter_id, d.nama AS dokter, j.hari, j.jam_mulai, j.jam_selesai
     FROM tbl_dokter d JOIN tbl_poli p ON p.id = d.poli_id AND p.aktif = 1
     LEFT JOIN tbl_jadwal j ON j.dokter_id = d.id AND j.aktif = 1
     WHERE d.aktif = 1 ORDER BY p.kode, d.nama, j.hari, j.jam_mulai'
) as $b) {
    if ($pilih !== '' && $b['poli'] !== $pilih) {
        continue;
    }
    $perPoli[$b['poli']][$b['dokter_id']]['nama'] = $b['dokter'];
    $perPoli[$b['poli']][$b['dokter_id']]['jadwal'] ??= [];
    if ($b['hari'] !== null) {
        $perPoli[$b['poli']][$b['dokter_id']]['jadwal'][] = $b;
    }
}
$libur = semua('SELECT tanggal, keterangan FROM tbl_libur WHERE tanggal >= ? ORDER BY tanggal', [date('Y-m-d')]);
$tanggalLibur = array_column($libur, 'tanggal');
$adaContoh = (bool) baris("SELECT 1 AS a FROM tbl_dokter WHERE aktif = 1 AND nama LIKE '%Contoh%' LIMIT 1");

halaman_awal('Dokter dan jadwal', 'jadwal');
?>
<div class="wadah">
    <h1>Dokter dan jadwal</h1>
    <?php if ($adaContoh): ?><p class="notice peringatan">Nama dan jadwal dokter berlabel "Contoh" adalah data fiktif untuk uji coba.</p><?php endif; ?>
    <div class="pilih-poli" role="group" aria-label="Saring poliklinik">
        <a href="jadwal.php"<?= $pilih === '' ? ' aria-current="true"' : '' ?>>Semua poli</a>
        <?php foreach ($daftarPoli as $p): ?>
            <a href="jadwal.php?poli=<?= e(rawurlencode($p)) ?>"<?= $pilih === $p ? ' aria-current="true"' : '' ?>><?= e($p) ?></a>
        <?php endforeach; ?>
    </div>
<?php if (!$perPoli): ?>
    <div class="kosong"><p>Belum ada dokter pada pilihan ini. Silakan hubungi loket pendaftaran.</p></div>
<?php endif; ?>
<?php foreach ($perPoli as $poli => $dokter): ?>
    <section class="blok">
        <h2><?= e($poli) ?></h2>
        <ul class="daftar-dokter">
        <?php foreach ($dokter as $d): $berikut = praktik_berikutnya($d['jadwal'], $tanggalLibur); ?>
            <li class="dokter">
                <div class="dokter-kepala">
                    <span class="inisial" aria-hidden="true"><?= e(inisial($d['nama'])) ?></span>
                    <h3><?= e($d['nama']) ?></h3>
                </div>
                <?php if ($d['jadwal']): ?>
                    <dl>
                    <?php foreach ($d['jadwal'] as $j): ?>
                        <dt><?= HARI[$j['hari']] ?></dt><dd><?= substr($j['jam_mulai'], 0, 5) ?> sampai <?= substr($j['jam_selesai'], 0, 5) ?></dd>
                    <?php endforeach; ?>
                    </dl>
                <?php else: ?>
                    <p>Jadwal belum diisi.</p>
                <?php endif; ?>
                <?php if ($berikut): ?>
                    <p class="berikut">Praktik terdekat: <?= e(format_tanggal($berikut)) ?></p>
                    <a class="btn btn-garis" href="../Pendaftaran/formpendaftaran.php?<?= e(http_build_query(['poli' => $poli, 'tanggal' => $berikut])) ?>">Daftar<span class="sr"> ke <?= e($d['nama']) ?></span></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>
<?php if ($libur): ?>
    <section class="blok">
        <h2>Hari libur mendatang</h2>
        <dl class="rinci">
            <?php foreach (array_slice($libur, 0, 10) as $l): ?><dt><?= e(format_tanggal($l['tanggal'])) ?></dt><dd><?= e($l['keterangan']) ?></dd><?php endforeach; ?>
        </dl>
    </section>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
