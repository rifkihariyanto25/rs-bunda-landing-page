<?php
// Aturan IGD, rawat inap, dan jadwal operasi.

// Mengambil pasien lama lewat rekam medik, atau membuat data pasien baru.
function pasien_dari_isian(array $d): array
{
    if (!tanggal_valid($d['tanggal_lahir']) || $d['tanggal_lahir'] > date('Y-m-d')) {
        throw new AturanDilanggar('Isi tanggal lahir yang benar.');
    }
    if ($d['rekam_medik'] === '' && ($d['nama'] === '' || mb_strlen($d['nama']) > 100 || mb_strlen($d['telepon']) > 20 || mb_strlen($d['alamat']) > 255)) {
        throw new AturanDilanggar('Isi nomor rekam medik, atau nama pasien baru.');
    }
    return data_induk($d);
}

function daftar_igd(array $d, int $level, string $keluhan): void
{
    if (!isset(LEVEL_IGD[$level]) || $keluhan === '' || mb_strlen($keluhan) > 500) {
        throw new AturanDilanggar('Pilih tingkat triase dan isi keluhan.');
    }
    transaksi(function () use ($d, $level, $keluhan) {
        $p = pasien_dari_isian($d);
        if (baris("SELECT 1 AS a FROM tbl_igd WHERE pasien_id = ? AND status = 'observasi'", [$p['id']])) {
            throw new AturanDilanggar('Pasien ini masih dalam observasi IGD.');
        }
        $jamin = cek_penjamin($d);
        mysqli_execute_query(db(), 'INSERT INTO tbl_igd (pasien_id, level, keluhan) VALUES (?, ?, ?)', [$p['id'], $level, $keluhan]);
        $id = mysqli_insert_id(db());
        simpan_penjamin('tbl_igd', $id, $jamin, 'G');
        mysqli_execute_query(db(), "INSERT INTO tbl_biaya (igd_id, kategori, nama, tarif) VALUES (?, 'layanan', 'Pelayanan IGD', ?)", [$id, TARIF_IGD]);
        catat('masuk IGD', $p['no_rm']);
    });
}

function keluar_igd(int $id, string $status): void
{
    if (!in_array($status, ['pulang', 'rawat_inap', 'dirujuk'], true)) {
        throw new AturanDilanggar('Pilih tindak lanjut.');
    }
    transaksi(function () use ($id, $status) {
        mysqli_execute_query(db(), "UPDATE tbl_igd SET status = ?, keluar = NOW() WHERE id = ? AND (status = 'observasi'
            OR (status = 'rawat_inap' AND ? <> 'rawat_inap' AND EXISTS (SELECT 1 FROM tbl_biaya WHERE igd_id = tbl_igd.id)))", [$status, $id, $status]);
        if (!mysqli_affected_rows(db())) {
            throw new AturanDilanggar('Data IGD sudah berubah.');
        }
        // Pasien yang lanjut rawat inap ditagih bersama tagihan inapnya.
        if ($status !== 'rawat_inap') {
            mysqli_execute_query(db(), 'UPDATE tbl_igd SET total = ? WHERE id = ?', [total_biaya('igd', $id), $id]);
        }
    });
    catat('keluar IGD', $id . ' ' . $status);
}

function rawat_masuk(array $d, int $kamarId, int $dokterId, string $diagnosis): int
{
    if ($diagnosis === '' || mb_strlen($diagnosis) > 500) {
        throw new AturanDilanggar('Isi diagnosis masuk.');
    }
    return transaksi(function () use ($d, $kamarId, $dokterId, $diagnosis) {
        if (!baris('SELECT 1 AS a FROM tbl_kamar WHERE id = ?', [$kamarId]) || !baris('SELECT 1 AS a FROM tbl_dokter WHERE id = ? AND aktif = 1', [$dokterId])) {
            throw new AturanDilanggar('Pilih kamar dan dokter penanggung jawab.');
        }
        if (baris('SELECT 1 AS a FROM tbl_rawat WHERE kamar_id = ? AND keluar IS NULL', [$kamarId])) {
            throw new AturanDilanggar('Tempat tidur sudah terisi.');
        }
        $p = pasien_dari_isian($d);
        if (baris('SELECT 1 AS a FROM tbl_rawat WHERE pasien_id = ? AND keluar IS NULL', [$p['id']])) {
            throw new AturanDilanggar('Pasien ini sedang dirawat.');
        }
        $jamin = cek_penjamin($d);
        // Penjamin yang sudah diverifikasi di IGD diteruskan ke rawat inap.
        $igd = baris("SELECT penjamin, nomor_penjamin FROM tbl_igd WHERE pasien_id = ? AND status IN ('observasi', 'rawat_inap') AND dibayar IS NULL ORDER BY id DESC LIMIT 1", [$p['id']]);
        if ($jamin[0] === 'umum' && $igd) {
            $jamin = [$igd['penjamin'], $igd['nomor_penjamin']];
        }
        mysqli_execute_query(db(), 'INSERT INTO tbl_rawat (pasien_id, kamar_id, dokter_id, diagnosis) VALUES (?, ?, ?, ?)', [$p['id'], $kamarId, $dokterId, $diagnosis]);
        $id = mysqli_insert_id(db());
        simpan_penjamin('tbl_rawat', $id, $jamin, 'R');
        mysqli_execute_query(db(), "UPDATE tbl_biaya b JOIN tbl_igd g ON g.id = b.igd_id SET b.rawat_id = ?, b.igd_id = NULL
            WHERE g.pasien_id = ? AND g.status IN ('observasi', 'rawat_inap') AND g.dibayar IS NULL", [$id, $p['id']]);
        mysqli_execute_query(db(), "UPDATE tbl_igd SET status = 'rawat_inap', keluar = NOW() WHERE pasien_id = ? AND status = 'observasi'", [$p['id']]);
        catat('rawat inap masuk', $p['no_rm']);
        return $id;
    });
}

function catat_perkembangan(int $rawatId, string $nama, string $isi): void
{
    if ($isi === '' || mb_strlen($isi) > 3000 || !baris('SELECT 1 AS a FROM tbl_rawat WHERE id = ? AND keluar IS NULL', [$rawatId])) {
        throw new AturanDilanggar('Catatan hanya dapat ditambahkan untuk pasien yang sedang dirawat.');
    }
    mysqli_execute_query(db(), 'INSERT INTO tbl_catatan (rawat_id, nama, isi) VALUES (?, ?, ?)', [$rawatId, $nama, $isi]);
    catat('catatan perawatan', 'rawat ' . $rawatId);
}

// Lama rawat dihitung per hari kalender, minimal satu hari.
function lama_rawat(string $masuk, string $keluar): int
{
    return max(1, (int) (new DateTime(substr($masuk, 0, 10)))->diff(new DateTime(substr($keluar, 0, 10)))->days);
}

function pulangkan(int $rawatId, string $ringkasan, int $biayaLain): void
{
    if ($ringkasan === '' || mb_strlen($ringkasan) > 5000 || $biayaLain < 0 || $biayaLain > 1000000000) {
        throw new AturanDilanggar('Isi ringkasan pulang dan biaya lain yang benar.');
    }
    transaksi(function () use ($rawatId, $ringkasan, $biayaLain) {
        $r = baris('SELECT r.masuk, k.tarif FROM tbl_rawat r JOIN tbl_kamar k ON k.id = r.kamar_id WHERE r.id = ? AND r.keluar IS NULL', [$rawatId]);
        if (!$r) {
            throw new AturanDilanggar('Pasien ini sudah dipulangkan.');
        }
        $hari = lama_rawat($r['masuk'], date('Y-m-d'));
        mysqli_execute_query(db(), 'UPDATE tbl_rawat SET keluar = NOW(), ringkasan = ?, hari = ?, biaya_lain = ?, total = ? WHERE id = ?',
            [$ringkasan, $hari, $biayaLain, $hari * $r['tarif'] + total_biaya('rawat', $rawatId) + $biayaLain, $rawatId]);
        catat('rawat inap pulang', 'rawat ' . $rawatId);
    });
}

// Tagihan IGD dan rawat inap dibayar dengan aturan penjamin yang sama.
function bayar_tagihan(string $jenis, int $id, string $metode): void
{
    [$tabel, $syarat] = $jenis === 'igd' ? ['tbl_igd', "status IN ('pulang', 'dirujuk')"] : ['tbl_rawat', 'keluar IS NOT NULL'];
    transaksi(function () use ($tabel, $syarat, $id, $metode) {
        $t = baris("SELECT penjamin FROM $tabel WHERE id = ? AND $syarat AND dibayar IS NULL", [$id]);
        if (!$t) {
            throw new AturanDilanggar('Tagihan tidak dapat dibayar. Periksa statusnya.');
        }
        if ($t['penjamin'] !== 'umum') {
            $metode = 'penjamin';
        } elseif (!isset(METODE[$metode]) || $metode === 'penjamin') {
            throw new AturanDilanggar('Pilih metode pembayaran.');
        }
        mysqli_execute_query(db(), "UPDATE $tabel SET metode = ?, dibayar = NOW() WHERE id = ?", [$metode, $id]);
    });
    catat('pembayaran ' . $jenis, $jenis . ' ' . $id);
}

function cek_penjamin(array $d): array
{
    $penjamin = ($d['penjamin'] ?? '') ?: 'umum';
    $nomor = $d['nomor_penjamin'] ?? '';
    if (!isset(PENJAMIN[$penjamin])) {
        throw new AturanDilanggar('Pilih cara bayar.');
    }
    if ($penjamin !== 'umum' && ($pesan = verifikasi_penjamin($penjamin, $nomor)) !== null) {
        throw new AturanDilanggar($pesan);
    }
    return [$penjamin, $penjamin === 'umum' ? '' : $nomor];
}

function simpan_penjamin(string $tabel, int $id, array $jamin, string $kode): void
{
    if ($jamin[0] !== 'umum') {
        mysqli_execute_query(db(), "UPDATE $tabel SET penjamin = ?, nomor_penjamin = ?, sep = ? WHERE id = ?", [...$jamin, sprintf('SIM-SEP-%s%06d', $kode, $id), $id]);
    }
}

// $jenis: 'igd' atau 'rawat'.
function kolom_biaya(string $jenis): string
{
    return $jenis === 'igd' ? 'igd_id' : 'rawat_id';
}

function total_biaya(string $jenis, int $id): int
{
    return (int) baris('SELECT COALESCE(SUM(jumlah * tarif), 0) AS n FROM tbl_biaya WHERE ' . kolom_biaya($jenis) . ' = ?', [$id])['n'];
}

function masih_dirawat(string $jenis, int $id): bool
{
    return (bool) baris($jenis === 'igd' ? "SELECT 1 AS a FROM tbl_igd WHERE id = ? AND status = 'observasi'"
        : 'SELECT 1 AS a FROM tbl_rawat WHERE id = ? AND keluar IS NULL', [$id]);
}

// Menambah obat, pemeriksaan penunjang, atau tindakan ke pasien IGD atau rawat inap.
function tambah_biaya(string $jenis, int $id, string $kategori, int $acuanId, int $jumlah, string $nama, int $tarif): void
{
    transaksi(function () use ($jenis, $id, $kategori, $acuanId, $jumlah, $nama, $tarif) {
        if (!masih_dirawat($jenis, $id)) {
            throw new AturanDilanggar('Pasien sudah tidak dalam perawatan.');
        }
        $obatId = null;
        if ($kategori === 'obat') {
            $o = baris('SELECT nama, harga FROM tbl_obat WHERE id = ? AND aktif = 1', [$acuanId]);
            if (!$o || $jumlah < 1 || $jumlah > 1000) {
                throw new AturanDilanggar('Pilih obat dan jumlah yang benar.');
            }
            mysqli_execute_query(db(), 'UPDATE tbl_obat SET stok = stok - ? WHERE id = ? AND stok >= ?', [$jumlah, $acuanId, $jumlah]);
            if (!mysqli_affected_rows(db())) {
                throw new AturanDilanggar('Stok ' . $o['nama'] . ' tidak cukup.');
            }
            [$nama, $tarif, $obatId] = [$o['nama'], (int) $o['harga'], $acuanId];
        } elseif ($kategori === 'penunjang') {
            $j = baris('SELECT nama, tarif FROM tbl_penunjang_jenis WHERE id = ?', [$acuanId]);
            if (!$j) {
                throw new AturanDilanggar('Pilih pemeriksaan.');
            }
            [$nama, $tarif, $jumlah] = [$j['nama'], (int) $j['tarif'], 1];
        } elseif ($kategori !== 'tindakan' || $nama === '' || mb_strlen($nama) > 200 || $tarif < 0 || $tarif > 1000000000) {
            throw new AturanDilanggar('Isi nama tindakan dan tarif yang benar.');
        } else {
            $jumlah = 1;
        }
        mysqli_execute_query(db(), 'INSERT INTO tbl_biaya (' . kolom_biaya($jenis) . ', kategori, nama, jumlah, tarif, obat_id) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $kategori, $nama, $jumlah, $tarif, $obatId]);
        catat('tambah ' . $kategori, $jenis . ' ' . $id);
    });
}

// Membatalkan salah catat. Stok obat dikembalikan.
function hapus_biaya(string $jenis, int $id, int $biayaId): void
{
    transaksi(function () use ($jenis, $id, $biayaId) {
        $b = baris('SELECT * FROM tbl_biaya WHERE id = ? AND ' . kolom_biaya($jenis) . ' = ?', [$biayaId, $id]);
        if (!$b || !masih_dirawat($jenis, $id) || $b['selesai'] !== null || !in_array($b['kategori'], ['obat', 'penunjang', 'tindakan'], true)) {
            throw new AturanDilanggar('Catatan ini tidak dapat dibatalkan.');
        }
        if ($b['obat_id'] !== null) {
            mysqli_execute_query(db(), 'UPDATE tbl_obat SET stok = stok + ? WHERE id = ?', [$b['jumlah'], $b['obat_id']]);
        }
        mysqli_execute_query(db(), 'DELETE FROM tbl_biaya WHERE id = ?', [$biayaId]);
        catat('batal ' . $b['kategori'], $jenis . ' ' . $id);
    });
}

function isi_hasil_inap(int $id, string $hasil): void
{
    if ($hasil === '' || mb_strlen($hasil) > 5000) {
        throw new AturanDilanggar('Isi hasil pemeriksaan (maksimal 5000 karakter).');
    }
    mysqli_execute_query(db(), "UPDATE tbl_biaya SET hasil = ?, selesai = NOW() WHERE id = ? AND kategori = 'penunjang' AND selesai IS NULL", [$hasil, $id]);
    if (!mysqli_affected_rows(db())) {
        throw new AturanDilanggar('Hasil sudah diisi.');
    }
    catat('hasil penunjang', 'biaya ' . $id);
}

// Operasi selesai otomatis masuk tagihan IGD atau rawat inap pasien.
function ubah_operasi(int $id, string $status): void
{
    if (!in_array($status, ['selesai', 'batal'], true)) {
        throw new AturanDilanggar('Status tidak dikenal.');
    }
    transaksi(function () use ($id, $status) {
        $o = baris("SELECT * FROM tbl_operasi WHERE id = ? AND status = 'dijadwalkan'", [$id]);
        if (!$o) {
            throw new AturanDilanggar('Jadwal ini sudah berubah.');
        }
        if ($status === 'selesai') {
            $rawat = baris('SELECT id FROM tbl_rawat WHERE pasien_id = ? AND keluar IS NULL', [$o['pasien_id']]);
            $igd = $rawat ? null : baris("SELECT id FROM tbl_igd WHERE pasien_id = ? AND status = 'observasi'", [$o['pasien_id']]);
            if (!$rawat && !$igd) {
                throw new AturanDilanggar('Daftarkan pasien ke rawat inap atau IGD dahulu agar biaya operasi tertagih.');
            }
            mysqli_execute_query(db(), "INSERT INTO tbl_biaya (igd_id, rawat_id, kategori, nama, tarif) VALUES (?, ?, 'operasi', ?, ?)",
                [$igd['id'] ?? null, $rawat['id'] ?? null, $o['tindakan'], $o['tarif']]);
        }
        mysqli_execute_query(db(), 'UPDATE tbl_operasi SET status = ? WHERE id = ?', [$status, $id]);
        catat('status operasi', $id . ' ' . $status);
    });
}

function jadwalkan_operasi(array $d, int $dokterId, string $ruang, string $mulai, int $menit, string $tindakan, int $tarif = 0): void
{
    $awal = DateTime::createFromFormat('Y-m-d\TH:i', $mulai);
    if (!$awal || $awal < new DateTime() || $menit < 15 || $menit > 1440 || $ruang === '' || mb_strlen($ruang) > 30 || $tindakan === '' || mb_strlen($tindakan) > 200 || $tarif < 0 || $tarif > 1000000000) {
        throw new AturanDilanggar('Periksa ruang, tindakan, durasi, dan waktu mulai yang belum lewat.');
    }
    $a = $awal->format('Y-m-d H:i:00');
    $b = (clone $awal)->modify("+$menit minutes")->format('Y-m-d H:i:00');
    transaksi(function () use ($d, $dokterId, $ruang, $tindakan, $a, $b, $tarif) {
        if (!baris('SELECT 1 AS a FROM tbl_dokter WHERE id = ? AND aktif = 1', [$dokterId])) {
            throw new AturanDilanggar('Pilih dokter.');
        }
        if (baris("SELECT 1 AS a FROM tbl_operasi WHERE status = 'dijadwalkan' AND (ruang = ? OR dokter_id = ?) AND mulai < ? AND selesai > ?", [$ruang, $dokterId, $b, $a])) {
            throw new AturanDilanggar('Ruang atau dokter sudah terjadwal pada waktu tersebut.');
        }
        $p = pasien_dari_isian($d);
        mysqli_execute_query(db(), 'INSERT INTO tbl_operasi (pasien_id, dokter_id, ruang, mulai, selesai, tindakan, tarif) VALUES (?, ?, ?, ?, ?, ?, ?)', [$p['id'], $dokterId, $ruang, $a, $b, $tindakan, $tarif]);
        catat('jadwal operasi', $p['no_rm']);
    });
}

// Isian identitas pasien yang dipakai bersama oleh IGD, rawat inap, dan operasi.
function isian_pasien(bool $denganPenjamin = false): string
{
    $jamin = '';
    if ($denganPenjamin) {
        $jamin = '<label>Cara bayar <select name="penjamin" id="penjamin">';
        foreach (PENJAMIN as $k => $v) {
            $jamin .= '<option value="' . $k . '">' . $v . '</option>';
        }
        $jamin .= '</select></label><label id="grup-penjamin">Nomor kartu BPJS atau asuransi <input type="text" name="nomor_penjamin" id="nomor_penjamin" maxlength="30"></label>';
    }
    return '<p>Pasien lama: isi nomor rekam medik dan tanggal lahir. Pasien baru: kosongkan rekam medik.</p>
    <div class="dua">
        <label>Nomor rekam medik <input type="text" name="rekam_medik" maxlength="20"></label>
        <label>Tanggal lahir <input type="date" name="tanggal_lahir" required max="' . date('Y-m-d') . '"></label>
        <label>Nama pasien baru <input type="text" name="nama" maxlength="100"></label>
        <label>Telepon <input type="tel" name="telepon" maxlength="20"></label>
    </div>
    <label>Alamat <input type="text" name="alamat" maxlength="255"></label>' . $jamin;
}

function baca_isian_pasien(): array
{
    return ['rekam_medik' => input('rekam_medik'), 'tanggal_lahir' => input('tanggal_lahir'), 'nama' => input('nama'), 'telepon' => input('telepon'), 'alamat' => input('alamat'), 'penjamin' => input('penjamin'), 'nomor_penjamin' => input('nomor_penjamin')];
}

// Menjalankan aksi formulir lalu kembali ke halaman asal.
function proses_form(callable $aksi, string $berhasil, string $kembali): void
{
    cek_csrf();
    try {
        $aksi();
        flash($berhasil);
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
    redirect($kembali);
}

// Daftar obat, penunjang, tindakan, dan operasi pasien beserta formulir tambahannya.
function panel_biaya(string $jenis, int $id, array $user): void
{
    $aktif = masih_dirawat($jenis, $id);
    $medis = in_array($user['peran'], ['dokter', 'perawat', 'admin', 'superadmin'], true);
    $dokter = $user['peran'] === 'dokter' || adalah_admin($user);
    $isi = semua('SELECT * FROM tbl_biaya WHERE ' . kolom_biaya($jenis) . ' = ? ORDER BY id', [$id]);
    $sembunyi = csrf_field() . '<input type="hidden" name="rawatan" value="' . $id . '">';
    echo '<h3 class="blok">Obat, pemeriksaan, dan tindakan</h3>';
    if (!$isi) {
        echo '<p class="redup">Belum ada catatan.</p>';
    }
    echo '<ul class="daftar">';
    foreach ($isi as $b) {
        echo '<li><strong>' . e($b['nama']) . '</strong>' . ($b['jumlah'] > 1 ? ', ' . (int) $b['jumlah'] : '') . ' <small>' . e(ucfirst($b['kategori'])) . ', ' . e(waktu_singkat($b['waktu'])) . '</small>';
        if ($b['kategori'] === 'penunjang') {
            // Hasil pemeriksaan hanya untuk tenaga medis.
            echo $medis ? '<p>' . ($b['selesai'] ? nl2br(e($b['hasil'])) : 'Menunggu hasil.') . '</p>' : '';
        }
        if ($aktif && $medis && $b['selesai'] === null && in_array($b['kategori'], ['obat', 'penunjang', 'tindakan'], true)) {
            echo '<form method="post">' . $sembunyi . '<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="biaya_id" value="' . (int) $b['id'] . '">'
                . '<button type="submit" class="btn btn-kecil btn-garis">Batalkan ' . e($b['nama']) . '</button></form>';
        }
        echo '</li>';
    }
    echo '</ul>';
    if (!$aktif || !$medis) {
        return;
    }
    $opsi = fn (array $baris, callable $label) => implode('', array_map(fn ($x) => '<option value="' . (int) $x['id'] . '">' . e($label($x)) . '</option>', $baris));
    echo '<form method="post" class="saring">' . $sembunyi . '<input type="hidden" name="aksi" value="obat"><label>Obat <select name="acuan">'
        . $opsi(semua('SELECT id, nama, stok FROM tbl_obat WHERE aktif = 1 ORDER BY nama'), fn ($o) => $o['nama'] . ' (stok ' . $o['stok'] . ')')
        . '</select></label><label>Jumlah <input type="number" name="jumlah" min="1" value="1" required></label><button type="submit" class="btn">Beri obat</button></form>';
    if ($dokter) {
        echo '<form method="post" class="saring">' . $sembunyi . '<input type="hidden" name="aksi" value="penunjang"><label>Laboratorium atau radiologi <select name="acuan">'
            . $opsi(semua('SELECT id, nama FROM tbl_penunjang_jenis ORDER BY kategori, nama'), fn ($j) => $j['nama'])
            . '</select></label><button type="submit" class="btn">Minta pemeriksaan</button></form>';
    }
    echo '<form method="post" class="saring">' . $sembunyi . '<input type="hidden" name="aksi" value="tindakan"><label>Tindakan <input type="text" name="nama_tindakan" maxlength="200" required></label>'
        . '<label>Tarif (Rp) <input type="number" name="tarif" min="0" required></label><button type="submit" class="btn">Catat tindakan</button></form>';
}

// Memproses formulir dari panel_biaya.
function aksi_biaya(string $jenis, string $aksi, array $user): void
{
    if (!in_array($user['peran'], ['dokter', 'perawat', 'admin', 'superadmin'], true)
        || ($aksi === 'penunjang' && $user['peran'] !== 'dokter' && !adalah_admin($user))) {
        throw new AturanDilanggar('Anda tidak berwenang melakukan tindakan ini.');
    }
    $id = (int) input('rawatan');
    if ($aksi === 'hapus') {
        hapus_biaya($jenis, $id, (int) input('biaya_id'));
    } else {
        tambah_biaya($jenis, $id, $aksi, (int) input('acuan'), (int) input('jumlah'), input('nama_tindakan'), (int) input('tarif'));
    }
}
