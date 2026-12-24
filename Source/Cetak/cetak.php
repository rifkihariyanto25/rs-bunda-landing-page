<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();
$jenis = ambil('jenis');
$p = baris('SELECT * FROM tbl_pendaftaran WHERE id = ?', [(int) ambil('id')]);

// Jawaban yang sama untuk data yang tidak ada dan data milik orang lain.
if (!$p || !boleh_cetak($jenis, $p, $user) || !isset(dokumen_tersedia((int) $p['id'])[$jenis])) {
    http_response_code(404);
    die('Dokumen tidak ditemukan.');
}
$m = baris('SELECT * FROM tbl_pemeriksaan WHERE pendaftaran_id = ?', [$p['id']]);
$judul = ['struk' => 'Struk pembayaran', 'resep' => 'Resep obat', 'rujukan' => 'Surat rujukan', 'hasil' => 'Hasil pemeriksaan penunjang'][$jenis];

catat('cetak ' . $jenis, 'pendaftaran ' . $p['id']);
halaman_awal($judul);
?>
<div class="sempit">
    <article class="panel dokumen">
        <p><strong>RSU Bunda Purwokerto</strong></p>
        <h1><?= $judul ?></h1>
        <dl class="rinci">
            <dt>Tanggal kunjungan</dt><dd><?= e(format_tanggal($p['tanggal_layanan'])) ?></dd>
            <dt>Nomor antrian</dt><dd><?= e(kode_antrian($p['poliklinik'], (int) $p['nomor_antrian'])) ?></dd>
            <dt>Pasien</dt><dd><?= e($p['nama']) ?></dd>
            <dt>Tanggal lahir</dt><dd><?= e(format_tanggal($p['tanggal_lahir'])) ?></dd>
            <dt>No. rekam medik</dt><dd><?= e($p['rekam_medik'] ?: 'Belum ada') ?></dd>
            <dt>Penjamin</dt><dd><?= e(PENJAMIN[$p['penjamin']]) ?><?= $p['sep'] !== '' ? ', ' . e($p['sep']) : '' ?></dd>
            <dt>Dokter</dt><dd><?= e($p['dokter']) ?> (<?= e($p['poliklinik']) ?>)</dd>
        </dl>
        <?php if ($jenis === 'struk'): $b = baris('SELECT * FROM tbl_pembayaran WHERE pendaftaran_id = ?', [$p['id']]); ?>
            <dl class="rinci">
                <dt>No. struk</dt><dd><?= e(sprintf('BYR-%06d', $b['id'])) ?></dd>
                <dt>Konsultasi</dt><dd><?= rupiah((int) $b['biaya_konsultasi']) ?></dd>
                <dt>Tindakan</dt><dd><?= rupiah((int) $b['biaya_tindakan']) ?></dd>
                <dt>Obat</dt><dd><?= rupiah((int) $b['biaya_obat']) ?></dd>
                <dt>Penunjang</dt><dd><?= rupiah((int) $b['biaya_penunjang']) ?></dd>
                <dt>Total</dt><dd><strong><?= rupiah((int) $b['total']) ?></strong></dd>
                <dt>Metode</dt><dd><?= e(METODE[$b['metode']]) ?></dd>
                <dt>Diterima</dt><dd><?= rupiah((int) $b['diterima']) ?></dd>
                <dt>Kembalian</dt><dd><?= rupiah($b['diterima'] - $b['total']) ?></dd>
                <dt>Waktu bayar</dt><dd><?= e($b['dibayar']) ?></dd>
            </dl>
            <p><small>Sistem simulasi. Struk ini bukan bukti pembayaran resmi.</small></p>
        <?php elseif ($jenis === 'resep'): ?>
            <ol><?php foreach (rincian_resep((int) $m['id']) as $r): ?><li><strong><?= e($r['nama_obat']) ?></strong>, <?= (int) $r['jumlah'] ?> <?= e($r['satuan']) ?>. <?= e($r['aturan_pakai']) ?></li><?php endforeach; ?></ol>
            <p class="ttd">Tanda tangan dokter</p>
        <?php elseif ($jenis === 'hasil'): ?>
            <?php foreach (semua('SELECT * FROM tbl_penunjang WHERE pendaftaran_id = ? AND selesai IS NOT NULL ORDER BY id', [$p['id']]) as $h): ?>
                <h2><?= e($h['nama']) ?></h2>
                <p><?= nl2br(e($h['hasil'])) ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Mohon pemeriksaan dan penanganan lebih lanjut untuk pasien tersebut.</p>
            <dl class="rinci">
                <dt>Dirujuk ke</dt><dd><?= e($m['rujukan_tujuan']) ?></dd>
                <dt>Diagnosis</dt><dd><?= e(trim($m['icd_kode'] . ' ' . $m['diagnosis'])) ?></dd>
                <dt>Alasan</dt><dd><?= e($m['rujukan_alasan']) ?></dd>
            </dl>
            <p class="ttd">Tanda tangan dokter</p>
        <?php endif; ?>
    </article>
    <p class="tanpa-cetak blok"><button type="button" class="btn" data-cetak hidden>Cetak</button></p>
</div>
<?php halaman_akhir(); ?>
