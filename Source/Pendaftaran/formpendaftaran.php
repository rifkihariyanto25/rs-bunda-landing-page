<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();

// Biodata pendaftaran terakhir diisikan kembali agar tidak diketik ulang.
$lalu = mysqli_fetch_assoc(mysqli_execute_query(db(),
    'SELECT rekam_medik, tanggal_lahir, alamat FROM tbl_pendaftaran WHERE user_id = ? AND nama = ? ORDER BY id DESC LIMIT 1',
    [$user['id'], $user['fullname']]));

// Urutan kunci harus sama dengan urutan kolom pada simpan_pendaftaran().
$data = [
    'nama' => $user['fullname'],
    'rekam_medik' => $lalu['rekam_medik'] ?? '',
    'tanggal_lahir' => $lalu['tanggal_lahir'] ?? '',
    'telepon' => $user['telepon'],
    'alamat' => $lalu['alamat'] ?? '',
    'jenis_pendaftaran' => $lalu ? 'Pasien Lama' : '',
    'poliklinik' => isset($_GET['poli']) && is_string($_GET['poli']) && isset(POLIKLINIK[$_GET['poli']]) ? $_GET['poli'] : '',
    'tanggal_layanan' => '',
];
if ($data['rekam_medik'] === '') {
    $data['jenis_pendaftaran'] = '';
}
$err = [];
$hariIni = date('Y-m-d');
$batas = date('Y-m-d', strtotime('+' . BATAS_HARI . ' days'));

// Mengembalikan id pendaftaran, atau null jika pasien sudah terdaftar pada jadwal yang sama.
// Kunci database mencegah nomor antrian dan pendaftaran ganda.
function simpan_pendaftaran(array $d, int $userId): ?int
{
    if ((int) mysqli_fetch_row(mysqli_query(db(), "SELECT GET_LOCK('antrian_bunda', 10)"))[0] !== 1) {
        throw new RuntimeException('Antrian sedang sibuk.');
    }
    try {
        $sudahAda = mysqli_fetch_row(mysqli_execute_query(db(),
            "SELECT 1 FROM tbl_pendaftaran WHERE user_id = ? AND nama = ? AND poliklinik = ? AND tanggal_layanan = ? AND status IN ('menunggu', 'dipanggil')",
            [$userId, $d['nama'], $d['poliklinik'], $d['tanggal_layanan']]));
        if ($sudahAda) {
            return null;
        }
        $nomor = (int) mysqli_fetch_row(mysqli_execute_query(db(),
            'SELECT COALESCE(MAX(nomor_antrian), 0) + 1 FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ?',
            [$d['tanggal_layanan'], $d['poliklinik']]))[0];
        mysqli_execute_query(db(),
            'INSERT INTO tbl_pendaftaran (user_id, nama, rekam_medik, tanggal_lahir, telepon, alamat, jenis_pendaftaran, poliklinik, tanggal_layanan, nomor_antrian)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, ...array_values($d), $nomor]);
        return mysqli_insert_id(db());
    } finally {
        mysqli_query(db(), "SELECT RELEASE_LOCK('antrian_bunda')");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = input($k);
    }

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $err['nama'] = 'Isi nama pasien (maksimal 100 karakter).';
    }
    if (mb_strlen($data['rekam_medik']) > 20 || ($data['jenis_pendaftaran'] === 'Pasien Lama' && $data['rekam_medik'] === '')) {
        $err['rekam_medik'] = 'Pasien lama wajib mengisi nomor rekam medik (maksimal 20 karakter).';
    }
    if (!tanggal_valid($data['tanggal_lahir']) || $data['tanggal_lahir'] > $hariIni) {
        $err['tanggal_lahir'] = 'Isi tanggal lahir yang tidak melewati hari ini.';
    }
    if (!preg_match('/^\+?[0-9]{8,15}$/', $data['telepon'])) {
        $err['telepon'] = 'Nomor handphone berisi 8 sampai 15 angka.';
    }
    if ($data['alamat'] === '' || mb_strlen($data['alamat']) > 255) {
        $err['alamat'] = 'Isi alamat (maksimal 255 karakter).';
    }
    if (!in_array($data['jenis_pendaftaran'], JENIS_PENDAFTARAN, true)) {
        $err['jenis_pendaftaran'] = 'Pilih jenis pendaftaran.';
    }
    if (!isset(POLIKLINIK[$data['poliklinik']])) {
        $err['poliklinik'] = 'Pilih poliklinik.';
    }
    if (!tanggal_valid($data['tanggal_layanan']) || $data['tanggal_layanan'] < $hariIni || $data['tanggal_layanan'] > $batas) {
        $err['tanggal_layanan'] = 'Pilih tanggal antara hari ini dan ' . BATAS_HARI . ' hari ke depan.';
    }

    if (!$err) {
        $id = simpan_pendaftaran($data, (int) $user['id']);
        if ($id !== null) {
            flash('Pendaftaran berhasil. Simpan nomor antrian Anda.');
            redirect('../Informasi-page/informasi.php?id=' . $id);
        }
        $err['poliklinik'] = 'Pasien ini sudah terdaftar di poliklinik dan tanggal tersebut.';
    }
}

$sifat = fn (string $k) => isset($err[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
$salah = fn (string $k) => isset($err[$k]) ? '<span class="error" id="err-' . $k . '">' . e($err[$k]) . '</span>' : '';
$isian = function (string $nama, string $label, string $tipe, string $atribut) use (&$data, $sifat, $salah) {
    echo '<label for="' . $nama . '">' . $label . '</label>';
    echo '<input type="' . $tipe . '" id="' . $nama . '" name="' . $nama . '" value="' . e($data[$nama]) . '" ' . $atribut . $sifat($nama) . '>';
    echo $salah($nama);
};
$pilihan = function (string $nama, string $label, array $opsi) use (&$data, $sifat, $salah) {
    echo '<label for="' . $nama . '">' . $label . '</label><select id="' . $nama . '" name="' . $nama . '" required' . $sifat($nama) . '>';
    echo '<option value="">Pilih ' . strtolower($label) . '</option>';
    foreach ($opsi as $o) {
        echo '<option' . ($data[$nama] === $o ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    echo '</select>' . $salah($nama);
};

halaman_awal('Daftar berobat', 'pendaftaran');
?>
<div class="sedang">
    <h1>Daftar berobat</h1>
    <p class="pengantar">Semua isian wajib diisi. Ubah nama jika Anda mendaftarkan anggota keluarga.</p>
    <form method="post" class="form panel">
        <?= csrf_field() ?>
        <?php if ($err): ?><p class="error" role="alert">Pendaftaran belum tersimpan. Periksa isian yang diberi keterangan.</p><?php endif; ?>
        <fieldset>
            <legend>Jadwal kunjungan</legend>
            <div class="dua">
                <div><?php $pilihan('poliklinik', 'Poliklinik', array_keys(POLIKLINIK)); ?></div>
                <div><?php $isian('tanggal_layanan', 'Tanggal kunjungan', 'date', 'min="' . $hariIni . '" max="' . $batas . '" required'); ?></div>
            </div>
        </fieldset>
        <fieldset>
            <legend>Data pasien</legend>
            <?php $isian('nama', 'Nama pasien', 'text', 'maxlength="100" required autocomplete="name"'); ?>
            <div class="dua">
                <div><?php $isian('tanggal_lahir', 'Tanggal lahir', 'date', 'max="' . $hariIni . '" required'); ?></div>
                <div><?php $isian('telepon', 'Nomor handphone', 'tel', 'required autocomplete="tel"'); ?></div>
            </div>
            <?php $isian('alamat', 'Alamat', 'text', 'maxlength="255" required autocomplete="street-address"'); ?>
            <?php $pilihan('jenis_pendaftaran', 'Jenis pendaftaran', JENIS_PENDAFTARAN); ?>
            <div id="grup-rekam"><?php $isian('rekam_medik', 'Nomor rekam medik (pasien lama)', 'text', 'maxlength="20"'); ?></div>
        </fieldset>
        <button type="submit" class="btn">Ambil nomor antrian</button>
    </form>
</div>
<?php halaman_akhir(); ?>
