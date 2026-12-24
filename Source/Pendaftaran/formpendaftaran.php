<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();
$loket = petugas($user);

// Langkah 1 (GET): pilih poliklinik dan tanggal. Langkah 2 (POST): pilih dokter dan isi biodata.
$daftarPoli = nama_poli_aktif();
$poli = in_array(ambil('poli'), $daftarPoli, true) ? ambil('poli') : '';
$tanggal = ambil('tanggal');

$jadwal = [];
$pesanJadwal = '';
if ($poli !== '' && $tanggal !== '') {
    try {
        $jadwal = jadwal_tersedia($poli, $tanggal);
        if (!$jadwal) {
            $pesanJadwal = 'Tidak ada jadwal praktik ' . $poli . ' pada ' . format_tanggal($tanggal) . '. Pilih tanggal lain atau lihat jadwal dokter.';
        }
    } catch (AturanDilanggar $ex) {
        $pesanJadwal = $ex->getMessage();
    }
}

// Biodata pendaftaran terakhir diisikan kembali. Petugas loket selalu mulai dari formulir kosong.
$lalu = $loket ? null : baris(
    'SELECT rekam_medik, tanggal_lahir, alamat FROM tbl_pendaftaran WHERE user_id = ? AND nama = ? ORDER BY id DESC LIMIT 1',
    [$user['id'], $user['fullname']]
);
$data = [
    'nama' => $loket ? '' : $user['fullname'],
    'rekam_medik' => $lalu['rekam_medik'] ?? '',
    'tanggal_lahir' => $lalu['tanggal_lahir'] ?? '',
    'telepon' => $loket ? '' : $user['telepon'],
    'alamat' => $lalu['alamat'] ?? '',
    'jenis_pendaftaran' => !empty($lalu['rekam_medik']) ? 'Pasien Lama' : '',
    'penjamin' => 'umum',
    'nomor_penjamin' => '',
];
$jadwalId = 0;
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = input($k);
    }
    $jadwalId = (int) input('jadwal');
    $err = validasi_pasien($data);
    if (!$jadwalId) {
        $err['jadwal'] = 'Pilih jadwal dokter.';
    }
    if (!$err) {
        try {
            $id = daftar_antrian((int) $user['id'], $data, $poli, $tanggal, $jadwalId);
            flash('Pendaftaran berhasil. Simpan nomor antrian Anda.');
            redirect('../Informasi-page/informasi.php?id=' . $id);
        } catch (AturanDilanggar $ex) {
            $err['jadwal'] = $ex->getMessage();
        }
    }
}

$sifat = fn (string $k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
$salah = fn (string $k) => isset($err[$k]) ? '<span class="error" id="err-' . $k . '">' . e($err[$k]) . '</span>' : '';
$isian = function (string $nama, string $label, string $tipe, string $atribut) use (&$data, $sifat, $salah) {
    echo '<label for="' . $nama . '">' . $label . '</label>';
    echo '<input type="' . $tipe . '" id="' . $nama . '" name="' . $nama . '" value="' . e($data[$nama]) . '" ' . $atribut . $sifat($nama) . '>';
    echo $salah($nama);
};
$tersedia = array_filter($jadwal, fn ($j) => $j['tutup'] === null);

halaman_awal($loket ? 'Daftar di loket' : 'Daftar berobat', 'pendaftaran');
?>
<div class="sedang">
    <h1><?= $loket ? 'Daftar di loket' : 'Daftar berobat' ?></h1>
    <p class="pengantar"><?= $loket ? 'Untuk pasien yang datang langsung.' : 'Isi 3 langkah. Untuk keluarga, ganti nama dan tanggal lahirnya.' ?></p>

    <form method="get" action="#langkah2" class="form panel">
        <h2>1. Pilih poli dan tanggal</h2>
        <div class="dua">
            <div>
                <label for="poli">Poliklinik</label>
                <select id="poli" name="poli" required>
                    <option value="">Pilih poliklinik</option>
                    <?php foreach ($daftarPoli as $p): ?><option<?= $p === $poli ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="tanggal">Tanggal kunjungan</label>
                <input type="date" id="tanggal" name="tanggal" required value="<?= e($tanggal) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . BATAS_HARI . ' days')) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-garis">Cari dokter</button>
    </form>

<?php if ($pesanJadwal): ?>
    <p class="notice peringatan blok" role="alert" id="langkah2"><?= e($pesanJadwal) ?></p>
<?php elseif ($jadwal): ?>
    <form method="post" action="#langkah2" class="form panel blok" id="langkah2">
        <?= csrf_field() ?>
        <?php if ($err): ?><p class="error" role="alert">Pendaftaran belum tersimpan. <?= e($err['jadwal'] ?? 'Periksa isian yang diberi keterangan.') ?></p><?php endif; ?>
        <fieldset>
            <legend>2. Pilih dokter</legend>
            <p><?= e($poli) ?>, <?= e(format_tanggal($tanggal)) ?></p>
            <?php foreach ($jadwal as $j): ?>
                <label class="slot">
                    <input type="radio" name="jadwal" value="<?= (int) $j['id'] ?>" required<?= $j['tutup'] ? ' disabled' : '' ?><?= (int) $j['id'] === $jadwalId ? ' checked' : '' ?>>
                    <span><strong><?= e($j['dokter']) ?></strong>
                    <?= substr($j['jam_mulai'], 0, 5) ?> sampai <?= substr($j['jam_selesai'], 0, 5) ?>.
                    <?= e($j['tutup'] ?? 'Sisa ' . $j['sisa'] . ' dari ' . $j['kuota'] . ' kuota') ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <?php if ($tersedia): ?>
        <fieldset>
            <legend>3. Data pasien</legend>
            <?php $isian('nama', 'Nama pasien', 'text', 'maxlength="100" required'); ?>
            <div class="dua">
                <div><?php $isian('tanggal_lahir', 'Tanggal lahir', 'date', 'max="' . date('Y-m-d') . '" required'); ?></div>
                <div><?php $isian('telepon', 'Nomor handphone', 'tel', 'required autocomplete="tel"'); ?></div>
            </div>
            <?php $isian('alamat', 'Alamat', 'text', 'maxlength="255" required'); ?>
            <label for="jenis_pendaftaran">Sudah pernah berobat di sini?</label>
            <select id="jenis_pendaftaran" name="jenis_pendaftaran" required<?= $sifat('jenis_pendaftaran') ?>>
                <option value="">Pilih jawaban</option>
                <?php foreach (JENIS_PENDAFTARAN as $o): ?><option value="<?= e($o) ?>"<?= $data['jenis_pendaftaran'] === $o ? ' selected' : '' ?>><?= $o === 'Pasien Lama' ? 'Sudah pernah' : 'Belum pernah' ?></option><?php endforeach; ?>
            </select>
            <?= $salah('jenis_pendaftaran') ?>
            <div id="grup-rekam"><?php $isian('rekam_medik', 'Nomor rekam medik di kartu berobat (contoh RM000001)', 'text', 'maxlength="20"'); ?></div>
            <label for="penjamin">Cara bayar</label>
            <select id="penjamin" name="penjamin"><?php foreach (PENJAMIN as $k => $v): ?><option value="<?= $k ?>"<?= $data['penjamin'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            <?= $salah('penjamin') ?>
            <div id="grup-penjamin"><?php $isian('nomor_penjamin', 'Nomor kartu BPJS atau asuransi', 'text', 'maxlength="30"'); ?></div>
        </fieldset>
        <button type="submit" class="btn">Ambil nomor antrian</button>
        <?php else: ?>
            <p>Semua jadwal pada tanggal ini tertutup. Pilih tanggal lain.</p>
        <?php endif; ?>
    </form>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
