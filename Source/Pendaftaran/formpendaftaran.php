<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_login();

$user = mysqli_fetch_assoc(mysqli_execute_query(db(), 'SELECT fullname, telepon FROM tbl_user WHERE id = ?', [$_SESSION['user_id']]));
// Urutan kunci harus sama dengan urutan kolom pada simpan_pendaftaran().
$data = [
    'nama' => $user['fullname'] ?? '', 'rekam_medik' => '', 'tanggal_lahir' => '', 'telepon' => $user['telepon'] ?? '',
    'alamat' => '', 'jenis_pendaftaran' => '', 'poliklinik' => '', 'tanggal_layanan' => '',
];
$err = [];
$hariIni = date('Y-m-d');

// Nomor antrian berurutan per poliklinik dan tanggal. Indeks unik mencegah nomor ganda.
function simpan_pendaftaran(array $d, int $userId): int
{
    for ($percobaan = 1; ; $percobaan++) {
        $nomor = (int) mysqli_fetch_row(mysqli_execute_query(db(),
            'SELECT COALESCE(MAX(nomor_antrian), 0) + 1 FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ?',
            [$d['tanggal_layanan'], $d['poliklinik']]))[0];
        try {
            mysqli_execute_query(db(),
                'INSERT INTO tbl_pendaftaran (user_id, nama, rekam_medik, tanggal_lahir, telepon, alamat, jenis_pendaftaran, poliklinik, tanggal_layanan, nomor_antrian)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, ...array_values($d), $nomor]);
            return mysqli_insert_id(db());
        } catch (mysqli_sql_exception $ex) {
            // 1062: nomor baru saja diambil pendaftar lain.
            if ($ex->getCode() !== 1062 || $percobaan >= 5) {
                throw $ex;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    foreach (array_keys($data) as $k) {
        $data[$k] = input($k);
    }

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $err['nama'] = 'Isi nama pendaftar.';
    }
    if (mb_strlen($data['rekam_medik']) > 20 || ($data['jenis_pendaftaran'] === 'Pasien Lama' && $data['rekam_medik'] === '')) {
        $err['rekam_medik'] = 'Pasien lama wajib mengisi nomor rekam medik (maksimal 20 karakter).';
    }
    if (!tanggal_valid($data['tanggal_lahir']) || $data['tanggal_lahir'] > $hariIni) {
        $err['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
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
    if (!tanggal_valid($data['tanggal_layanan']) || $data['tanggal_layanan'] < $hariIni) {
        $err['tanggal_layanan'] = 'Pilih tanggal hari ini atau sesudahnya.';
    }

    if (!$err) {
        $id = simpan_pendaftaran($data, $_SESSION['user_id']);
        flash('Pendaftaran berhasil.');
        redirect('../Informasi-page/informasi.php?id=' . $id);
    }
}

$salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$isian = function (string $nama, string $label, string $tipe, string $atribut = 'required') use (&$data, $salah) {
    echo '<label for="' . $nama . '">' . $label . '</label>';
    echo '<input type="' . $tipe . '" id="' . $nama . '" name="' . $nama . '" value="' . e($data[$nama]) . '" ' . $atribut . '>';
    echo $salah($nama);
};
$pilihan = function (string $nama, string $label, array $opsi) use (&$data, $salah) {
    echo '<label for="' . $nama . '">' . $label . '</label><select id="' . $nama . '" name="' . $nama . '" required>';
    echo '<option value="">Pilih ' . $label . '</option>';
    foreach ($opsi as $o) {
        echo '<option' . ($data[$nama] === $o ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    echo '</select>' . $salah($nama);
};

halaman_awal('Pendaftaran Online', 'pendaftaran');
?>
<div class="dua-kolom">
    <form method="post" class="form kartu">
        <h1>Pendaftaran Online</h1>
        <?= csrf_field() ?>
        <h2>Biodata</h2>
        <?php
        $isian('nama', 'Nama', 'text', 'maxlength="100" required');
        $isian('rekam_medik', 'Nomor Rekam Medik (pasien lama)', 'text', 'maxlength="20"');
        $isian('tanggal_lahir', 'Tanggal Lahir', 'date', 'max="' . $hariIni . '" required');
        $isian('telepon', 'Nomor Handphone', 'tel');
        $isian('alamat', 'Alamat', 'text', 'maxlength="255" required');
        ?>
        <h2>Layanan</h2>
        <?php
        $pilihan('jenis_pendaftaran', 'Jenis Pendaftaran', JENIS_PENDAFTARAN);
        $pilihan('poliklinik', 'Poliklinik', array_keys(POLIKLINIK));
        $isian('tanggal_layanan', 'Tanggal Layanan', 'date', 'min="' . $hariIni . '" required');
        ?>
        <button type="submit" class="btn">Simpan</button>
    </form>
    <img class="gambar" src="../../Assets/images/gambar-formpendaftaran.png" alt="Konsultasi pasien dengan dokter">
</div>
<?php halaman_akhir(); ?>
