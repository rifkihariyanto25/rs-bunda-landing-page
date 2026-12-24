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
        mysqli_execute_query(db(), 'INSERT INTO tbl_igd (pasien_id, level, keluhan) VALUES (?, ?, ?)', [$p['id'], $level, $keluhan]);
        catat('masuk IGD', $p['no_rm']);
    });
}

function keluar_igd(int $id, string $status): void
{
    if (!in_array($status, ['pulang', 'rawat_inap', 'dirujuk'], true)) {
        throw new AturanDilanggar('Pilih tindak lanjut.');
    }
    mysqli_execute_query(db(), "UPDATE tbl_igd SET status = ?, keluar = NOW() WHERE id = ? AND status = 'observasi'", [$status, $id]);
    if (!mysqli_affected_rows(db())) {
        throw new AturanDilanggar('Data IGD sudah berubah.');
    }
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
        mysqli_execute_query(db(), 'INSERT INTO tbl_rawat (pasien_id, kamar_id, dokter_id, diagnosis) VALUES (?, ?, ?, ?)', [$p['id'], $kamarId, $dokterId, $diagnosis]);
        $id = mysqli_insert_id(db());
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
            [$ringkasan, $hari, $biayaLain, $hari * $r['tarif'] + $biayaLain, $rawatId]);
        catat('rawat inap pulang', 'rawat ' . $rawatId);
    });
}

function bayar_rawat(int $rawatId, string $metode): void
{
    if (!isset(METODE[$metode])) {
        throw new AturanDilanggar('Pilih metode pembayaran.');
    }
    mysqli_execute_query(db(), 'UPDATE tbl_rawat SET metode = ?, dibayar = NOW() WHERE id = ? AND keluar IS NOT NULL AND dibayar IS NULL', [$metode, $rawatId]);
    if (!mysqli_affected_rows(db())) {
        throw new AturanDilanggar('Tagihan tidak dapat dibayar. Periksa statusnya.');
    }
    catat('pembayaran inap', 'rawat ' . $rawatId);
}

function jadwalkan_operasi(array $d, int $dokterId, string $ruang, string $mulai, int $menit, string $tindakan): void
{
    $awal = DateTime::createFromFormat('Y-m-d\TH:i', $mulai);
    if (!$awal || $awal < new DateTime() || $menit < 15 || $menit > 1440 || $ruang === '' || mb_strlen($ruang) > 30 || $tindakan === '' || mb_strlen($tindakan) > 200) {
        throw new AturanDilanggar('Periksa ruang, tindakan, durasi, dan waktu mulai yang belum lewat.');
    }
    $a = $awal->format('Y-m-d H:i:00');
    $b = (clone $awal)->modify("+$menit minutes")->format('Y-m-d H:i:00');
    transaksi(function () use ($d, $dokterId, $ruang, $tindakan, $a, $b) {
        if (!baris('SELECT 1 AS a FROM tbl_dokter WHERE id = ? AND aktif = 1', [$dokterId])) {
            throw new AturanDilanggar('Pilih dokter.');
        }
        if (baris("SELECT 1 AS a FROM tbl_operasi WHERE status = 'dijadwalkan' AND (ruang = ? OR dokter_id = ?) AND mulai < ? AND selesai > ?", [$ruang, $dokterId, $b, $a])) {
            throw new AturanDilanggar('Ruang atau dokter sudah terjadwal pada waktu tersebut.');
        }
        $p = pasien_dari_isian($d);
        mysqli_execute_query(db(), 'INSERT INTO tbl_operasi (pasien_id, dokter_id, ruang, mulai, selesai, tindakan) VALUES (?, ?, ?, ?, ?, ?)', [$p['id'], $dokterId, $ruang, $a, $b, $tindakan]);
        catat('jadwal operasi', $p['no_rm']);
    });
}

// Isian identitas pasien yang dipakai bersama oleh IGD, rawat inap, dan operasi.
function isian_pasien(): string
{
    return '<p>Pasien lama: isi nomor rekam medik dan tanggal lahir. Pasien baru: kosongkan rekam medik.</p>
    <div class="dua">
        <label>Nomor rekam medik <input type="text" name="rekam_medik" maxlength="20"></label>
        <label>Tanggal lahir <input type="date" name="tanggal_lahir" required max="' . date('Y-m-d') . '"></label>
        <label>Nama pasien baru <input type="text" name="nama" maxlength="100"></label>
        <label>Telepon <input type="tel" name="telepon" maxlength="20"></label>
    </div>
    <label>Alamat <input type="text" name="alamat" maxlength="255"></label>';
}

function baca_isian_pasien(): array
{
    return ['rekam_medik' => input('rekam_medik'), 'tanggal_lahir' => input('tanggal_lahir'), 'nama' => input('nama'), 'telepon' => input('telepon'), 'alamat' => input('alamat')];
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
