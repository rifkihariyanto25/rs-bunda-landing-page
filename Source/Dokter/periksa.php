<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('dokter');
$dokter = dokter_dari_akun((int) $user['id']);
$id = (int) ambil('id');
$p = $dokter ? pasien_dokter($id, (int) $dokter['id']) : null;
if (!$p || $p['status'] !== 'dipanggil') {
    flash('Panggil pasien terlebih dahulu.');
    redirect('antrian.php');
}

const BARIS_RESEP = 5;
$isi = ['keluhan' => '', 'diagnosis' => '', 'tindakan' => '', 'biaya_tindakan' => 0, 'rujukan_tujuan' => '', 'rujukan_alasan' => ''];
$baris = array_fill(0, BARIS_RESEP, ['obat_id' => 0, 'jumlah' => 0, 'aturan' => '']);
$err = '';
$triase = baris('SELECT * FROM tbl_triase WHERE pendaftaran_id = ?', [$id]);
$alergi = baris('SELECT alergi FROM tbl_pasien WHERE id = ?', [$p['pasien_id']])['alergi'] ?? '';
$isi['keluhan'] = $triase['keluhan'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($isi) as $k) {
        $isi[$k] = input($k);
    }
    $isi['biaya_tindakan'] = (int) $isi['biaya_tindakan'];
    foreach ($baris as $i => &$r) {
        $r = [
            'obat_id' => (int) ($_POST['obat'][$i] ?? 0),
            'jumlah' => (int) ($_POST['jumlah'][$i] ?? 0),
            'aturan' => is_string($_POST['aturan'][$i] ?? null) ? trim($_POST['aturan'][$i]) : '',
        ];
    }
    unset($r);
    try {
        simpan_pemeriksaan((int) $user['id'], $id, $isi, array_values(array_filter($baris, fn ($r) => $r['obat_id'] > 0)));
        flash('Pemeriksaan disimpan.');
        redirect('antrian.php');
    } catch (AturanDilanggar $ex) {
        $err = $ex->getMessage();
    }
}

$obat = semua('SELECT id, nama, satuan, stok FROM tbl_obat WHERE aktif = 1 ORDER BY nama');
$riwayat = semua(
    'SELECT m.diagnosis, m.tindakan, x.tanggal_layanan, x.poliklinik FROM tbl_pemeriksaan m JOIN tbl_pendaftaran x ON x.id = m.pendaftaran_id
     WHERE x.pasien_id = ? ORDER BY m.id DESC LIMIT 5', [$p['pasien_id']]);

halaman_awal('Periksa pasien', 'periksa');
?>
<div class="sedang">
    <h1>Periksa pasien</h1>
    <p class="pengantar"><?= e(kode_antrian($p['poliklinik'], (int) $p['nomor_antrian'])) ?>, <?= e($p['nama']) ?>, lahir <?= e(format_tanggal($p['tanggal_lahir'])) ?></p>
    <?php if ($alergi !== ''): ?><p class="notice peringatan" role="alert">Alergi: <?= e($alergi) ?></p><?php endif; ?>
    <?php if ($triase): ?>
        <dl class="rinci panel">
            <dt>Tekanan darah</dt><dd><?= (int) $triase['sistolik'] ?>/<?= (int) $triase['diastolik'] ?> mmHg</dd>
            <dt>Nadi</dt><dd><?= (int) $triase['nadi'] ?> kali per menit</dd>
            <dt>Suhu</dt><dd><?= e($triase['suhu']) ?> &deg;C</dd>
            <dt>Napas</dt><dd><?= (int) $triase['napas'] ?> kali per menit</dd>
            <dt>Saturasi oksigen</dt><dd><?= (int) $triase['saturasi'] ?>%</dd>
            <dt>Berat dan tinggi</dt><dd><?= e($triase['berat']) ?> kg, <?= e($triase['tinggi']) ?> cm</dd>
        </dl>
    <?php endif; ?>
    <?php if ($riwayat): ?>
        <details class="panel"><summary>Riwayat pemeriksaan (<?= count($riwayat) ?>)</summary>
            <?php foreach ($riwayat as $r): ?><p><strong><?= e(format_tanggal($r['tanggal_layanan'])) ?>, <?= e($r['poliklinik']) ?>.</strong> <?= e($r['diagnosis']) ?><?= $r['tindakan'] !== '' ? '. Tindakan: ' . e($r['tindakan']) : '' ?></p><?php endforeach; ?>
        </details>
    <?php endif; ?>
    <form method="post" class="form panel blok">
        <?= csrf_field() ?>
        <?php if ($err): ?><p class="error" role="alert"><?= e($err) ?></p><?php endif; ?>
        <label for="keluhan">Keluhan</label><textarea id="keluhan" name="keluhan" rows="3" required><?= e($isi['keluhan']) ?></textarea>
        <label for="diagnosis">Diagnosis</label><textarea id="diagnosis" name="diagnosis" rows="3" required><?= e($isi['diagnosis']) ?></textarea>
        <label for="tindakan">Tindakan</label><textarea id="tindakan" name="tindakan" rows="2"><?= e($isi['tindakan']) ?></textarea>
        <label for="biaya_tindakan">Biaya tindakan (Rp)</label><input type="number" id="biaya_tindakan" name="biaya_tindakan" min="0" value="<?= (int) $isi['biaya_tindakan'] ?>">
        <fieldset>
            <legend>Resep</legend>
            <?php if (!$obat): ?><p>Data obat belum diisi oleh apoteker.</p><?php else: ?>
            <?php foreach ($baris as $i => $r): $n = $i + 1; ?>
                <div class="baris-resep">
                    <select name="obat[<?= $i ?>]" aria-label="Obat <?= $n ?>"><option value="0">Pilih obat</option>
                        <?php foreach ($obat as $o): ?><option value="<?= (int) $o['id'] ?>"<?= $r['obat_id'] === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['nama'] . ' (stok ' . $o['stok'] . ' ' . $o['satuan'] . ')') ?></option><?php endforeach; ?>
                    </select>
                    <input type="number" name="jumlah[<?= $i ?>]" min="1" max="1000" value="<?= $r['jumlah'] ?: '' ?>" placeholder="Jumlah" aria-label="Jumlah obat <?= $n ?>">
                    <input type="text" name="aturan[<?= $i ?>]" maxlength="100" value="<?= e($r['aturan']) ?>" placeholder="Aturan pakai" aria-label="Aturan pakai obat <?= $n ?>">
                </div>
            <?php endforeach; endif; ?>
        </fieldset>
        <fieldset>
            <legend>Rujukan (isi jika perlu)</legend>
            <label for="rujukan_tujuan">Dirujuk ke</label><input type="text" id="rujukan_tujuan" name="rujukan_tujuan" maxlength="150" value="<?= e($isi['rujukan_tujuan']) ?>">
            <label for="rujukan_alasan">Alasan rujukan</label><textarea id="rujukan_alasan" name="rujukan_alasan" rows="2" maxlength="500"><?= e($isi['rujukan_alasan']) ?></textarea>
        </fieldset>
        <button type="submit" class="btn">Simpan dan selesaikan</button>
    </form>
</div>
<?php halaman_akhir(); ?>
