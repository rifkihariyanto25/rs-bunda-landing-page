<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('perawat');

// Kolom: label, batas bawah, batas atas, langkah.
const VITAL = [
    'sistolik' => ['Tekanan sistolik (mmHg)', 40, 300, 1], 'diastolik' => ['Tekanan diastolik (mmHg)', 20, 200, 1],
    'nadi' => ['Nadi (per menit)', 20, 250, 1], 'suhu' => ['Suhu (&deg;C)', 30, 45, 0.1],
    'napas' => ['Napas (per menit)', 5, 80, 1], 'saturasi' => ['Saturasi oksigen (%)', 50, 100, 1],
    'berat' => ['Berat (kg)', 1, 300, 0.1], 'tinggi' => ['Tinggi (cm)', 30, 250, 0.1],
];

$id = (int) ambil('id');
$p = $id ? baris("SELECT x.*, p.alergi FROM tbl_pendaftaran x JOIN tbl_pasien p ON p.id = x.pasien_id
                  WHERE x.id = ? AND x.tanggal_layanan = ? AND x.status IN ('menunggu', 'dipanggil')", [$id, date('Y-m-d')]) : null;

if ($p && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nilai = [];
    foreach (VITAL as $k => [, $min, $maks]) {
        $v = str_replace(',', '.', input($k));
        if (!is_numeric($v) || $v < $min || $v > $maks) {
            flash('Periksa isian tanda vital.');
            redirect('triase.php?id=' . $id);
        }
        $nilai[] = $v;
    }
    mysqli_execute_query(db(),
        'REPLACE INTO tbl_triase (pendaftaran_id, sistolik, diastolik, nadi, suhu, napas, saturasi, berat, tinggi, keluhan, perawat_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, ...$nilai, mb_substr(input('keluhan'), 0, 500), $user['id']]);
    mysqli_execute_query(db(), 'UPDATE tbl_pasien SET alergi = ? WHERE id = ?', [mb_substr(input('alergi'), 0, 255), $p['pasien_id']]);
    catat('triase', 'pendaftaran ' . $id);
    flash('Triase disimpan.');
    redirect('triase.php');
}

$daftar = semua("SELECT x.*, t.pendaftaran_id AS sudah FROM tbl_pendaftaran x LEFT JOIN tbl_triase t ON t.pendaftaran_id = x.id
                 WHERE x.tanggal_layanan = ? AND x.status IN ('menunggu', 'dipanggil') ORDER BY x.poliklinik, x.nomor_antrian", [date('Y-m-d')]);
halaman_awal('Triase', 'triase');
?>
<div class="wadah">
    <h1>Triase rawat jalan</h1>
<?php if ($p): $t = baris('SELECT * FROM tbl_triase WHERE pendaftaran_id = ?', [$id]); ?>
    <form method="post" class="form panel">
        <?= csrf_field() ?>
        <h2><?= e($p['nama']) ?>, <?= e($p['rekam_medik']) ?></h2>
        <label for="keluhan">Keluhan</label><textarea id="keluhan" name="keluhan" rows="2" maxlength="500" required><?= e($t['keluhan'] ?? '') ?></textarea>
        <label for="alergi">Alergi (kosongkan jika tidak ada)</label><input type="text" id="alergi" name="alergi" maxlength="255" value="<?= e($p['alergi']) ?>">
        <div class="dua">
        <?php foreach (VITAL as $k => [$label, $min, $maks, $langkah]): ?>
            <div><label for="<?= $k ?>"><?= $label ?></label><input type="number" id="<?= $k ?>" name="<?= $k ?>" min="<?= $min ?>" max="<?= $maks ?>" step="<?= $langkah ?>" value="<?= e($t[$k] ?? '') ?>" required></div>
        <?php endforeach; ?>
        </div>
        <button type="submit" class="btn">Simpan triase</button>
    </form>
<?php endif; ?>
    <section class="blok">
        <h2>Pasien hari ini</h2>
    <?php if (!$daftar): ?><div class="kosong"><p>Tidak ada pasien yang menunggu.</p></div>
    <?php else: ?>
        <div class="tabel" tabindex="0" role="region" aria-label="Pasien hari ini"><table>
            <thead><tr><th scope="col">Antrian</th><th scope="col">Pasien</th><th scope="col">Poliklinik</th><th scope="col">Triase</th></tr></thead>
            <tbody><?php foreach ($daftar as $d): ?>
                <tr><td><?= e(kode_antrian($d['poliklinik'], (int) $d['nomor_antrian'])) ?></td><td><?= e($d['nama']) ?></td><td><?= e($d['poliklinik']) ?></td>
                <td><a href="?id=<?= (int) $d['id'] ?>"><?= $d['sudah'] ? 'Ubah' : 'Isi' ?> triase <?= e($d['nama']) ?></a></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
    </section>
</div>
<?php halaman_akhir(); ?>
