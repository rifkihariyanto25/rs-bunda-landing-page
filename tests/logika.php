<?php
// Uji aturan antrian. Menghapus dan membuat ulang database uji dbbunda_test.
// Jalankan: php tests/logika.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$nama = 'dbbunda_test';
putenv("DB_NAME=$nama");
$akar = dirname(__DIR__);

$server = mysqli_connect(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '');
mysqli_query($server, "DROP DATABASE IF EXISTS $nama");
mysqli_multi_query($server, str_replace('dbbunda', $nama, file_get_contents("$akar/database.sql")));
while (mysqli_next_result($server)) {
}

require "$akar/Source/includes/app.php";

$gagal = 0;
function cek(string $judul, bool $benar): void
{
    global $gagal;
    echo ($benar ? 'ok    ' : 'GAGAL ') . $judul . "\n";
    $gagal += $benar ? 0 : 1;
}
function ditolak(callable $aksi, string $potongan): bool
{
    try {
        $aksi();
        return false;
    } catch (AturanDilanggar $ex) {
        return str_contains($ex->getMessage(), $potongan);
    }
}

$q = fn (string $sql) => mysqli_query(db(), $sql);
$q("INSERT INTO tbl_user (fullname, email, telepon, password) VALUES ('A','a@x.test','081234567890','-')");
$q("INSERT INTO tbl_dokter (nama, poli_id) SELECT 'Dokter Uji', id FROM tbl_poli WHERE kode = 'C'");

$kini = new DateTime('today 07:00');
$hariIni = $kini->format('Y-m-d');
$hari = (int) $kini->format('N');
$q("INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien) VALUES (1, $hari, '08:00', '12:00', 2, 15)");
$pasien = fn (string $n) => ['nama' => $n, 'rekam_medik' => '', 'tanggal_lahir' => '2000-01-01', 'telepon' => '081234567890', 'alamat' => 'Jl. Uji', 'jenis_pendaftaran' => 'Pasien Baru'];
$daftar = fn (string $n, $t = null, $jam = null) => daftar_antrian(1, $pasien($n), 'Poli THT', $t ?? $hariIni, 1, $jam ?? $kini);
$status = fn (int $id) => baris('SELECT status FROM tbl_pendaftaran WHERE id = ?', [$id])['status'];
$data = fn (int $id) => baris('SELECT * FROM tbl_pendaftaran WHERE id = ?', [$id]);

$a = $daftar('Ana');
cek('nomor pertama C01', kode_antrian('Poli THT', (int) $data($a)['nomor_antrian']) === 'C01');
cek('pendaftaran ganda ditolak', ditolak(fn () => $daftar('Ana'), 'sudah terdaftar'));
$b = $daftar('Beni');
cek('estimasi 08.00 dan 08.15', estimasi_jam($data($a)) === '08.00' && estimasi_jam($data($b)) === '08.15');
cek('kuota penuh ditolak', ditolak(fn () => $daftar('Caca'), 'Kuota penuh'));
batalkan_antrian($b, 1);
$c = $daftar('Caca');
cek('batal membuka kuota, nomor tidak dipakai ulang', (int) $data($c)['nomor_antrian'] === 3);
cek('batal dua kali ditolak', ditolak(fn () => batalkan_antrian($b, 1), 'tidak dapat'));
cek('batal milik orang lain ditolak', ditolak(fn () => batalkan_antrian($a, 99), 'tidak dapat'));
cek('setelah jam praktik ditolak', ditolak(fn () => $daftar('Dodi', null, new DateTime('today 12:00')), 'berakhir'));
cek('tanggal lampau ditolak', ditolak(fn () => $daftar('Dodi', date('Y-m-d', strtotime('-1 day'))), 'Pilih tanggal'));
cek('lebih dari 30 hari ditolak', ditolak(fn () => $daftar('Dodi', date('Y-m-d', strtotime('+31 days'))), 'Pilih tanggal'));
cek('hari tanpa jadwal ditolak', ditolak(fn () => $daftar('Dodi', date('Y-m-d', strtotime('+1 day'))), 'tidak tersedia'));
$depan = date('Y-m-d', strtotime('+7 days'));
$q("INSERT INTO tbl_libur VALUES ('$depan', 'Libur uji')");
cek('hari libur ditolak', ditolak(fn () => $daftar('Dodi', $depan), 'libur'));

panggil_berikutnya('Poli THT');
cek('panggil berikutnya memilih nomor terkecil', $status($a) === 'dipanggil');
panggil_berikutnya('Poli THT');
cek('nomor lama otomatis selesai', $status($a) === 'selesai' && $status($c) === 'dipanggil');
ubah_status($c, 'tidak_hadir');
ubah_status($c, 'menunggu');
cek('tidak hadir dapat dikembalikan', $status($c) === 'menunggu');
cek('transisi tidak sah ditolak', ditolak(fn () => ubah_status($a, 'menunggu'), 'berubah'));
cek('proses di luar tanggal ditolak', ditolak(fn () => ubah_status($c, 'dipanggil', '2000-01-01'), 'tanggal kunjungannya'));
ubah_status($c, 'batal');
cek('antrian kosong', ditolak(fn () => panggil_berikutnya('Poli THT'), 'Tidak ada'));

for ($i = 0; $i < BATAS_GAGAL_LOGIN; $i++) {
    catat_gagal_login('a@x.test');
}
cek('login diblokir setelah 5 kegagalan', login_diblokir('A@x.test') && !login_diblokir('b@x.test'));
cek('sel CSV berisi rumus dinetralkan', sel_csv('=1+1') === "'=1+1" && sel_csv('Ana') === 'Ana');

$senin = [['hari' => 1, 'jam_selesai' => '12:00:00']];
cek('praktik berikutnya hari ini', praktik_berikutnya($senin, [], new DateTime('2030-01-07 09:00')) === '2030-01-07');
cek('praktik berikutnya setelah jam selesai', praktik_berikutnya($senin, [], new DateTime('2030-01-07 13:00')) === '2030-01-14');
cek('praktik berikutnya melewati libur', praktik_berikutnya($senin, ['2030-01-07'], new DateTime('2030-01-07 09:00')) === '2030-01-14');
cek('inisial tanpa gelar', inisial('dr. Contoh Ayu, Sp.M') === 'CA');

// Pemeriksaan, pembayaran, dan obat.
$q("INSERT INTO tbl_user (fullname, email, telepon, password, peran) VALUES ('D','d@x.test','0','-','dokter'), ('E','e@x.test','0','-','dokter')");
$q("UPDATE tbl_dokter SET user_id = 2 WHERE id = 1");
$q("UPDATE tbl_poli SET tarif = 50000 WHERE kode = 'C'");
$q("INSERT INTO tbl_obat (nama, satuan, harga, stok) VALUES ('Uji', 'tablet', 1000, 5)");
$q("UPDATE tbl_jadwal SET kuota = 20");
$p = $daftar('Eko');
$isi = ['keluhan' => 'k', 'diagnosis' => 'd', 'tindakan' => '', 'biaya_tindakan' => 10000, 'rujukan_tujuan' => '', 'rujukan_alasan' => ''];
$resep = [['obat_id' => 1, 'jumlah' => 3, 'aturan' => '3x1']];
cek('periksa sebelum dipanggil ditolak', ditolak(fn () => simpan_pemeriksaan(2, $p, $isi, $resep), 'sedang dipanggil'));
ubah_status($p, 'dipanggil');
cek('akun tanpa data dokter ditolak', ditolak(fn () => simpan_pemeriksaan(3, $p, $isi, $resep), 'belum dihubungkan'));
cek('resep tidak lengkap ditolak', ditolak(fn () => simpan_pemeriksaan(2, $p, $isi, [['obat_id' => 1, 'jumlah' => 0, 'aturan' => '']]), 'baris resep'));
cek('kegagalan tidak menyisakan data', !baris('SELECT 1 AS a FROM tbl_pemeriksaan') && $status($p) === 'dipanggil');
simpan_pemeriksaan(2, $p, $isi, $resep);
cek('pemeriksaan menyelesaikan antrian', $status($p) === 'selesai');
cek('total tagihan 63000', tagihan($p)['total'] === 63000);
cek('obat sebelum lunas ditolak', ditolak(fn () => serahkan_obat(tagihan($p)['pemeriksaan_id']), 'setelah tagihan'));
cek('uang kurang ditolak', ditolak(fn () => bayar($p, 'tunai', 60000, 63000, 1), 'kurang'));
cek('total berubah ditolak', ditolak(fn () => bayar($p, 'tunai', 70000, 1, 1), 'berubah'));
bayar($p, 'tunai', 70000, 63000, 1);
cek('bayar dua kali ditolak', ditolak(fn () => bayar($p, 'tunai', 70000, 63000, 1), 'sudah dibayar'));
serahkan_obat(tagihan($p)['pemeriksaan_id']);
cek('stok berkurang', (int) baris('SELECT stok FROM tbl_obat')['stok'] === 2);
cek('serah dua kali ditolak', ditolak(fn () => serahkan_obat(tagihan($p)['pemeriksaan_id']), 'sudah diserahkan'));
$pd = $data($p);
cek('hak cetak', boleh_cetak('struk', $pd, ['peran' => 'pasien', 'id' => 1]) && !boleh_cetak('struk', $pd, ['peran' => 'pasien', 'id' => 9])
    && !boleh_cetak('rujukan', $pd, ['peran' => 'kasir', 'id' => 9]) && !boleh_cetak('resep', $pd, ['peran' => 'dokter', 'id' => 3])
    && boleh_cetak('resep', $pd, ['peran' => 'dokter', 'id' => 2]) && !boleh_cetak('lain', $pd, ['peran' => 'admin', 'id' => 1]));

// Data induk pasien.
$rm = $data($a)['rekam_medik'];
cek('nomor rekam medik otomatis', (bool) preg_match('/^RM\d{6}$/', $rm));
cek('pasien yang sama memakai rekam medik yang sama', data_induk($pasien('Ana'))['no_rm'] === $rm);
cek('rekam medik milik tanggal lahir lain ditolak', ditolak(fn () => data_induk(['rekam_medik' => $rm, 'tanggal_lahir' => '1999-01-01'] + $pasien('X')), 'tidak cocok'));

// Penunjang dan ICD-10.
$q("UPDATE tbl_penunjang_jenis SET tarif = 75000");
$f = $daftar('Fani');
ubah_status($f, 'dipanggil');
cek('ICD tidak dikenal ditolak', ditolak(fn () => simpan_pemeriksaan(2, $f, ['icd_kode' => 'XXX'] + $isi, []), 'ICD-10'));
simpan_pemeriksaan(2, $f, ['icd_kode' => 'J00', 'penunjang' => [1, 4]] + $isi, []);
cek('penunjang masuk tagihan', tagihan($f)['biaya_penunjang'] === 150000);
isi_hasil(1, 'Normal', 1);
cek('hasil tidak dapat ditimpa', ditolak(fn () => isi_hasil(1, 'Lain', 1), 'sudah diisi'));
cek('dokumen hasil tersedia', isset(dokumen_tersedia($f)['hasil']));

// IGD, rawat inap, operasi.
$baru = fn (string $n) => ['rekam_medik' => '', 'nama' => $n, 'tanggal_lahir' => '1990-05-05', 'telepon' => '', 'alamat' => ''];
daftar_igd($baru('Gina'), 1, 'Sesak');
cek('IGD ganda ditolak', ditolak(fn () => daftar_igd($baru('Gina'), 2, 'x'), 'masih dalam observasi'));
keluar_igd(1, 'rawat_inap');
cek('IGD keluar dua kali ditolak', ditolak(fn () => keluar_igd(1, 'rawat_inap'), 'sudah berubah'));
$q("INSERT INTO tbl_kamar (nama, kelas, tarif) VALUES ('K1','1',100000), ('K2','1',100000)");
$r = rawat_masuk($baru('Gina'), 1, 1, 'Uji');
cek('tempat tidur terisi ditolak', ditolak(fn () => rawat_masuk($baru('Hana'), 1, 1, 'x'), 'terisi'));
cek('pasien dirawat dua kali ditolak', ditolak(fn () => rawat_masuk($baru('Gina'), 2, 1, 'x'), 'sedang dirawat'));
cek('bayar sebelum pulang ditolak', ditolak(fn () => bayar_tagihan('rawat', $r, 'tunai'), 'tidak dapat'));
pulangkan($r, 'Membaik', 50000);
cek('total rawat satu hari, termasuk biaya IGD', (int) baris('SELECT total FROM tbl_rawat')['total'] === 150000 + TARIF_IGD);
cek('lama rawat', lama_rawat('2030-01-01 23:00', '2030-01-04') === 3);
bayar_tagihan('rawat', $r, 'tunai');
cek('bayar inap dua kali ditolak', ditolak(fn () => bayar_tagihan('rawat', $r, 'tunai'), 'tidak dapat'));
$besok = date('Y-m-d\TH:i', strtotime('+1 day'));
jadwalkan_operasi($baru('Gina'), 1, 'OK 1', $besok, 60, 'Uji');
cek('operasi bentrok ditolak', ditolak(fn () => jadwalkan_operasi($baru('Hana'), 1, 'OK 2', $besok, 30, 'x'), 'sudah terjadwal'));

// Simulasi penjamin, notifikasi, dan obat masuk.
cek('BPJS format salah', verifikasi_penjamin('bpjs', '123') !== null);
cek('BPJS tidak aktif', str_contains(verifikasi_penjamin('bpjs', '1234567890120'), 'tidak aktif'));
$g = daftar_antrian(1, $pasien('Ira') + ['penjamin' => 'bpjs', 'nomor_penjamin' => '1234567890123'], 'Poli THT', $hariIni, 1, $kini);
cek('SEP simulasi', str_starts_with($data($g)['sep'], 'SIM-SEP-'));
cek('notifikasi pendaftaran', jumlah_notifikasi(1) > 0);
ubah_status($g, 'dipanggil');
simpan_pemeriksaan(2, $g, $isi, []);
bayar($g, 'tunai', 0, tagihan($g)['total'], 1);
cek('penjamin menanggung', baris('SELECT metode FROM tbl_pembayaran WHERE pendaftaran_id = ?', [$g])['metode'] === 'penjamin');
$stok = (int) baris('SELECT stok FROM tbl_obat')['stok'];
obat_masuk(1, 10, 500, date('Y-m-d', strtotime('+1 year')), 'Uji');
cek('stok bertambah', (int) baris('SELECT stok FROM tbl_obat')['stok'] === $stok + 10);
cek('obat kedaluwarsa ditolak', ditolak(fn () => obat_masuk(1, 1, 1, '2000-01-01', 'x'), 'kedaluwarsa'));

// Biaya IGD dan rawat inap, penjamin, operasi, dan reset password.
$orang = fn (string $n, array $x = []) => array_merge(['rekam_medik' => '', 'tanggal_lahir' => '2000-01-02', 'nama' => $n, 'telepon' => '', 'alamat' => ''], $x);
$akhir = fn (string $t) => (int) baris("SELECT MAX(id) AS n FROM $t")['n'];
mysqli_query(db(), "INSERT INTO tbl_kamar (nama, kelas, tarif) VALUES ('Uji 9', '3', 100000)");
$kamar = $akhir('tbl_kamar');
daftar_igd($orang('Joko'), 2, 'demam');
$g = $akhir('tbl_igd');
$stok = (int) baris('SELECT stok FROM tbl_obat WHERE id = 1')['stok'];
$harga = (int) baris('SELECT harga FROM tbl_obat WHERE id = 1')['harga'];
tambah_biaya('igd', $g, 'obat', 1, 2, '', 0);
cek('total IGD', total_biaya('igd', $g) === TARIF_IGD + 2 * $harga);
hapus_biaya('igd', $g, $akhir('tbl_biaya'));
cek('batal obat mengembalikan stok', (int) baris('SELECT stok FROM tbl_obat WHERE id = 1')['stok'] === $stok);
cek('stok kurang ditolak', ditolak(fn () => tambah_biaya('igd', $g, 'obat', 1, 1000, '', 0), 'Stok'));
cek('tagihan IGD belum bisa dibayar', ditolak(fn () => bayar_tagihan('igd', $g, 'tunai'), 'tidak dapat dibayar'));
keluar_igd($g, 'pulang');
cek('biaya setelah pulang ditolak', ditolak(fn () => tambah_biaya('igd', $g, 'tindakan', 0, 1, 'x', 1), 'tidak dalam perawatan'));
bayar_tagihan('igd', $g, 'tunai');
cek('IGD lunas', baris('SELECT metode FROM tbl_igd WHERE id = ?', [$g])['metode'] === 'tunai');

$bpjs = ['penjamin' => 'bpjs', 'nomor_penjamin' => '1234567890123'];
daftar_igd($orang('Kiki', $bpjs), 1, 'nyeri');
$g = $akhir('tbl_igd');
tambah_biaya('igd', $g, 'tindakan', 0, 1, 'Jahit luka', 50000);
$rm = baris('SELECT p.no_rm FROM tbl_igd g JOIN tbl_pasien p ON p.id = g.pasien_id WHERE g.id = ?', [$g])['no_rm'];
$r = rawat_masuk($orang('', ['rekam_medik' => $rm]), $kamar, 1, 'Uji');
cek('biaya IGD pindah ke rawat inap', total_biaya('rawat', $r) === TARIF_IGD + 50000 && total_biaya('igd', $g) === 0);
cek('penjamin diteruskan', str_starts_with(baris('SELECT sep FROM tbl_rawat WHERE id = ?', [$r])['sep'], 'SIM-SEP-R'));
tambah_biaya('rawat', $r, 'penunjang', 1, 1, '', 0);
isi_hasil_inap($akhir('tbl_biaya'), 'Normal');
cek('pemeriksaan selesai tidak bisa dibatalkan', ditolak(fn () => hapus_biaya('rawat', $r, $akhir('tbl_biaya')), 'tidak dapat dibatalkan'));
jadwalkan_operasi($orang('', ['rekam_medik' => $rm]), 1, 'OK uji', date('Y-m-d\TH:i', strtotime('+2 days')), 60, 'Operasi uji', 1000000);
ubah_operasi($akhir('tbl_operasi'), 'selesai');
$lain = total_biaya('rawat', $r);
cek('operasi masuk tagihan', $lain >= TARIF_IGD + 50000 + 1000000);
pulangkan($r, 'baik', 25000);
cek('total rawat inap', (int) baris('SELECT total FROM tbl_rawat WHERE id = ?', [$r])['total'] === 100000 + $lain + 25000);
bayar_tagihan('rawat', $r, 'tunai');
cek('rawat ditanggung penjamin', baris('SELECT metode FROM tbl_rawat WHERE id = ?', [$r])['metode'] === 'penjamin');
jadwalkan_operasi($orang('Lina'), 1, 'OK dua', date('Y-m-d\TH:i', strtotime('+3 days')), 60, 'Operasi', 1);
cek('operasi tanpa rawatan ditolak', ditolak(fn () => ubah_operasi($akhir('tbl_operasi'), 'selesai'), 'Daftarkan pasien'));

$email = baris('SELECT email FROM tbl_user WHERE id = 1')['email'];
minta_reset('tidakada@example.com');
minta_reset($email);
$token = explode('token=', baris('SELECT tautan FROM tbl_email ORDER BY id DESC LIMIT 1')['tautan'])[1];
cek('email tak terdaftar diabaikan', (int) baris('SELECT COUNT(*) AS n FROM tbl_email')['n'] === 1);
cek('password pendek ditolak', ditolak(fn () => reset_password($token, 'abc', 'abc'), 'minimal'));
reset_password($token, 'passwordbaru1', 'passwordbaru1');
cek('password berganti', password_verify('passwordbaru1', baris('SELECT password FROM tbl_user WHERE id = 1')['password']));
cek('tautan sekali pakai', ditolak(fn () => reset_password($token, 'passwordbaru2', 'passwordbaru2'), 'tidak berlaku'));
for ($i = 0; $i < 5; $i++) { minta_reset($email); }
cek('permintaan reset dibatasi', (int) baris('SELECT COUNT(*) AS n FROM tbl_reset WHERE user_id = 1')['n'] === 3);

daftar_igd($orang('Mira'), 3, 'pusing');
$g = $akhir('tbl_igd');
keluar_igd($g, 'rawat_inap');
keluar_igd($g, 'pulang');
cek('batal rawat inap tetap tertagih', (int) baris('SELECT total FROM tbl_igd WHERE id = ?', [$g])['total'] === TARIF_IGD);

mysqli_query($server, "DROP DATABASE $nama");
echo $gagal ? "$gagal uji gagal\n" : "Semua uji lolos\n";
exit($gagal ? 1 : 0);
