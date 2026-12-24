<?php
// Aturan bisnis antrian. Halaman hanya memanggil fungsi di berkas ini.
// Penjelasan alur ada di docs/ALUR.md.

// Pelanggaran aturan yang pesannya aman ditampilkan kepada pengguna.
class AturanDilanggar extends Exception
{
}

// Transisi status yang sah: status asal => daftar status tujuan.
const TRANSISI = [
    'menunggu' => ['dipanggil', 'batal'],
    'dipanggil' => ['selesai', 'tidak_hadir'],
    'tidak_hadir' => ['menunggu'],
    'selesai' => [],
    'batal' => [],
];

function baris(string $sql, array $nilai = []): ?array
{
    return mysqli_fetch_assoc(mysqli_execute_query(db(), $sql, $nilai)) ?: null;
}

function semua(string $sql, array $nilai = []): array
{
    return mysqli_fetch_all(mysqli_execute_query(db(), $sql, $nilai), MYSQLI_ASSOC);
}

// Menjalankan $aksi sambil memegang kunci, agar nomor, kuota, dan status tidak bertabrakan.
function dengan_kunci(callable $aksi): mixed
{
    if ((int) mysqli_fetch_row(mysqli_query(db(), "SELECT GET_LOCK('antrian_bunda', 10)"))[0] !== 1) {
        throw new AturanDilanggar('Sistem sedang sibuk. Coba beberapa saat lagi.');
    }
    try {
        return $aksi();
    } finally {
        mysqli_query(db(), "SELECT RELEASE_LOCK('antrian_bunda')");
    }
}

function kode_antrian(string $poli, int $nomor): string
{
    static $kode = null;
    $kode ??= array_column(semua('SELECT nama, kode FROM tbl_poli'), 'kode', 'nama');
    return ($kode[$poli] ?? '') . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
}

function nama_poli_aktif(): array
{
    return array_column(semua('SELECT nama FROM tbl_poli WHERE aktif = 1 ORDER BY kode'), 'nama');
}

function libur(string $tanggal): ?string
{
    return baris('SELECT keterangan FROM tbl_libur WHERE tanggal = ?', [$tanggal])['keterangan'] ?? null;
}

// Tanggal praktik terdekat dari daftar jadwal (hari dan jam selesai), atau null jika tidak ada.
function praktik_berikutnya(array $jadwal, array $tanggalLibur, ?DateTimeInterface $kini = null): ?string
{
    $kini ??= new DateTime();
    for ($i = 0; $i <= BATAS_HARI; $i++) {
        $tgl = DateTime::createFromInterface($kini)->modify("+$i days");
        if (in_array($tgl->format('Y-m-d'), $tanggalLibur, true)) {
            continue;
        }
        foreach ($jadwal as $j) {
            if ((int) $j['hari'] === (int) $tgl->format('N') && ($i > 0 || $kini->format('H:i:s') < $j['jam_selesai'])) {
                return $tgl->format('Y-m-d');
            }
        }
    }
    return null;
}

// Huruf awal nama dokter, tanpa gelar, untuk pengganti foto.
function inisial(string $nama): string
{
    $bersih = preg_replace('/^(drg?\.|Dr\.)\s*|,.*$/iu', '', $nama);
    $kata = preg_split('/\s+/', trim($bersih), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    return mb_strtoupper(mb_substr($kata[0], 0, 1) . (count($kata) > 1 ? mb_substr(end($kata), 0, 1) : ''));
}

// Jadwal praktik satu poliklinik pada satu tanggal, beserta sisa kuota dan alasan jika tertutup.
function jadwal_tersedia(string $poli, string $tanggal, ?DateTimeInterface $kini = null): array
{
    $kini ??= new DateTime();
    $hariIni = $kini->format('Y-m-d');
    $batas = DateTime::createFromInterface($kini)->modify('+' . BATAS_HARI . ' days')->format('Y-m-d');
    if (!tanggal_valid($tanggal) || $tanggal < $hariIni || $tanggal > $batas) {
        throw new AturanDilanggar('Pilih tanggal antara hari ini dan ' . BATAS_HARI . ' hari ke depan.');
    }
    if (($alasan = libur($tanggal)) !== null) {
        throw new AturanDilanggar('Poliklinik libur pada tanggal tersebut: ' . $alasan . '.');
    }

    $jadwal = semua(
        "SELECT j.id, d.nama AS dokter, j.jam_mulai, j.jam_selesai, j.kuota, j.menit_per_pasien,
                (SELECT COUNT(*) FROM tbl_pendaftaran x WHERE x.jadwal_id = j.id AND x.tanggal_layanan = ? AND x.status <> 'batal') AS terisi
         FROM tbl_jadwal j
         JOIN tbl_dokter d ON d.id = j.dokter_id AND d.aktif = 1
         JOIN tbl_poli p ON p.id = d.poli_id AND p.aktif = 1
         WHERE j.aktif = 1 AND p.nama = ? AND j.hari = ?
         ORDER BY j.jam_mulai, d.nama",
        [$tanggal, $poli, (int) date('N', strtotime($tanggal))]
    );
    foreach ($jadwal as &$j) {
        $j['sisa'] = max(0, $j['kuota'] - $j['terisi']);
        $j['tutup'] = null;
        if ($tanggal === $hariIni && $kini->format('H:i:s') >= $j['jam_selesai']) {
            $j['tutup'] = 'Jam praktik sudah berakhir';
        } elseif ($j['sisa'] === 0) {
            $j['tutup'] = 'Kuota penuh';
        }
    }
    return $jadwal;
}

// Memvalidasi biodata. Mengembalikan daftar kesalahan per kolom.
function validasi_pasien(array $d): array
{
    $err = [];
    if ($d['nama'] === '' || mb_strlen($d['nama']) > 100) {
        $err['nama'] = 'Isi nama pasien (maksimal 100 karakter).';
    }
    if (!tanggal_valid($d['tanggal_lahir']) || $d['tanggal_lahir'] > date('Y-m-d') || $d['tanggal_lahir'] < '1900-01-01') {
        $err['tanggal_lahir'] = 'Isi tanggal lahir yang benar.';
    }
    if (!preg_match('/^\+?[0-9]{8,15}$/', $d['telepon'])) {
        $err['telepon'] = 'Nomor handphone berisi 8 sampai 15 angka.';
    }
    if ($d['alamat'] === '' || mb_strlen($d['alamat']) > 255) {
        $err['alamat'] = 'Isi alamat (maksimal 255 karakter).';
    }
    if (!in_array($d['jenis_pendaftaran'], JENIS_PENDAFTARAN, true)) {
        $err['jenis_pendaftaran'] = 'Pilih jenis pendaftaran.';
    }
    if (mb_strlen($d['rekam_medik']) > 20 || ($d['jenis_pendaftaran'] === 'Pasien Lama' && $d['rekam_medik'] === '')) {
        $err['rekam_medik'] = 'Pasien lama wajib mengisi nomor rekam medik (maksimal 20 karakter).';
    }
    $penjamin = $d['penjamin'] ?? 'umum';
    if (!isset(PENJAMIN[$penjamin])) {
        $err['penjamin'] = 'Pilih penjamin.';
    } elseif ($penjamin !== 'umum' && ($pesan = verifikasi_penjamin($penjamin, $d['nomor_penjamin'] ?? '')) !== null) {
        $err['nomor_penjamin'] = $pesan;
    }
    return $err;
}

// Mencari atau membuat data induk pasien. Nomor rekam medik dibuat otomatis.
// Harus dipanggil di bawah dengan_kunci() agar tidak ada data ganda.
function data_induk(array $d): array
{
    if ($d['rekam_medik'] !== '') {
        $p = baris('SELECT * FROM tbl_pasien WHERE no_rm = ? AND tanggal_lahir = ?', [$d['rekam_medik'], $d['tanggal_lahir']]);
        if (!$p) {
            throw new AturanDilanggar('Nomor rekam medik tidak cocok dengan tanggal lahir.');
        }
        return $p;
    }
    $p = baris('SELECT * FROM tbl_pasien WHERE nama = ? AND tanggal_lahir = ? AND telepon = ?', [$d['nama'], $d['tanggal_lahir'], $d['telepon']]);
    if ($p) {
        return $p;
    }
    mysqli_execute_query(db(), 'INSERT INTO tbl_pasien (nama, tanggal_lahir, telepon, alamat) VALUES (?, ?, ?, ?)',
        [$d['nama'], $d['tanggal_lahir'], $d['telepon'], $d['alamat']]);
    $id = mysqli_insert_id(db());
    mysqli_execute_query(db(), 'UPDATE tbl_pasien SET no_rm = ? WHERE id = ?', [sprintf('RM%06d', $id), $id]);
    return baris('SELECT * FROM tbl_pasien WHERE id = ?', [$id]);
}

// Membuat pendaftaran dan nomor antrian. Mengembalikan id pendaftaran.
function daftar_antrian(int $userId, array $d, string $poli, string $tanggal, int $jadwalId, ?DateTimeInterface $kini = null): int
{
    if (validasi_pasien($d)) {
        throw new AturanDilanggar('Data pasien belum lengkap.');
    }
    return dengan_kunci(function () use ($userId, $d, $poli, $tanggal, $jadwalId, $kini) {
        $jadwal = array_column(jadwal_tersedia($poli, $tanggal, $kini), null, 'id')[$jadwalId] ?? null;
        if (!$jadwal) {
            throw new AturanDilanggar('Jadwal dokter tidak tersedia. Pilih jadwal lain.');
        }
        if ($jadwal['tutup'] !== null) {
            throw new AturanDilanggar($jadwal['tutup'] . '. Pilih jadwal lain.');
        }
        // Satu pasien (nama dan tanggal lahir) hanya boleh punya satu antrian aktif per poli per hari.
        if (baris(
            "SELECT 1 AS ada FROM tbl_pendaftaran WHERE nama = ? AND tanggal_lahir = ? AND poliklinik = ? AND tanggal_layanan = ? AND status IN ('menunggu', 'dipanggil')",
            [$d['nama'], $d['tanggal_lahir'], $poli, $tanggal]
        )) {
            throw new AturanDilanggar('Pasien ini sudah terdaftar di poliklinik dan tanggal tersebut.');
        }
        $nomor = (int) baris(
            'SELECT COALESCE(MAX(nomor_antrian), 0) + 1 AS n FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ?',
            [$tanggal, $poli]
        )['n'];
        $pasien = data_induk($d);
        $d['rekam_medik'] = $pasien['no_rm'];
        mysqli_execute_query(db(),
            'INSERT INTO tbl_pendaftaran (user_id, nama, rekam_medik, tanggal_lahir, telepon, alamat, jenis_pendaftaran, poliklinik, tanggal_layanan, nomor_antrian, jadwal_id, dokter, pasien_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $d['nama'], $d['rekam_medik'], $d['tanggal_lahir'], $d['telepon'], $d['alamat'], $d['jenis_pendaftaran'],
                $poli, $tanggal, $nomor, $jadwalId, $jadwal['dokter'], $pasien['id']]
        );
        $id = mysqli_insert_id(db());
        $penjamin = $d['penjamin'] ?? 'umum';
        if ($penjamin !== 'umum') {
            mysqli_execute_query(db(), 'UPDATE tbl_pendaftaran SET penjamin = ?, nomor_penjamin = ?, sep = ? WHERE id = ?',
                [$penjamin, $d['nomor_penjamin'], sprintf('SIM-SEP-%06d', $id), $id]);
        }
        notifikasi($userId, 'Pendaftaran ' . $poli . ' berhasil. Nomor antrian ' . kode_antrian($poli, $nomor) . ', ' . format_tanggal($tanggal) . '.');
        catat('pendaftaran', $pasien['no_rm'] . ' ke ' . $poli);
        return $id;
    });
}

// Perkiraan jam dilayani: jam mulai praktik + (urutan pada jadwal x menit per pasien).
function estimasi_jam(array $p): ?string
{
    $j = $p['jadwal_id'] ? baris('SELECT jam_mulai, menit_per_pasien FROM tbl_jadwal WHERE id = ?', [$p['jadwal_id']]) : null;
    if (!$j) {
        return null;
    }
    $urutan = (int) baris(
        "SELECT COUNT(*) AS n FROM tbl_pendaftaran WHERE jadwal_id = ? AND tanggal_layanan = ? AND status <> 'batal' AND nomor_antrian < ?",
        [$p['jadwal_id'], $p['tanggal_layanan'], $p['nomor_antrian']]
    )['n'];
    return date('H.i', strtotime($j['jam_mulai']) + $urutan * $j['menit_per_pasien'] * 60);
}

// Mengubah status oleh petugas sesuai tabel TRANSISI.
function ubah_status(int $id, string $tujuan, ?string $hariIni = null): void
{
    $hariIni ??= date('Y-m-d');
    dengan_kunci(function () use ($id, $tujuan, $hariIni) {
        $p = baris('SELECT user_id, nomor_antrian, jadwal_id, poliklinik, tanggal_layanan, status FROM tbl_pendaftaran WHERE id = ?', [$id]);
        if (!$p || !in_array($tujuan, TRANSISI[$p['status']], true)) {
            throw new AturanDilanggar('Status sudah berubah. Periksa daftar terbaru.');
        }
        if ($tujuan !== 'batal' && $p['tanggal_layanan'] !== $hariIni) {
            throw new AturanDilanggar('Antrian hanya dapat diproses pada tanggal kunjungannya.');
        }
        // Setiap sesi dokter hanya memanggil satu nomor pada satu waktu.
        if ($tujuan === 'dipanggil') {
            mysqli_execute_query(db(),
                "UPDATE tbl_pendaftaran SET status = 'selesai' WHERE poliklinik = ? AND tanggal_layanan = ? AND jadwal_id <=> ? AND status = 'dipanggil'",
                [$p['poliklinik'], $p['tanggal_layanan'], $p['jadwal_id']]);
        }
        mysqli_execute_query(db(), 'UPDATE tbl_pendaftaran SET status = ? WHERE id = ?', [$tujuan, $id]);
        if ($tujuan === 'dipanggil') {
            notifikasi((int) $p['user_id'], 'Nomor ' . kode_antrian($p['poliklinik'], (int) $p['nomor_antrian']) . ' dipanggil. Silakan menuju ' . $p['poliklinik'] . '.');
        }
        catat('status antrian', 'pendaftaran ' . $id . ' ke ' . $tujuan);
    });
}

function panggil_berikutnya(string $poli, ?string $hariIni = null): void
{
    $hariIni ??= date('Y-m-d');
    $p = baris(
        "SELECT id FROM tbl_pendaftaran WHERE poliklinik = ? AND tanggal_layanan = ? AND status = 'menunggu' ORDER BY nomor_antrian LIMIT 1",
        [$poli, $hariIni]
    );
    if (!$p) {
        throw new AturanDilanggar('Tidak ada pasien yang menunggu.');
    }
    ubah_status((int) $p['id'], 'dipanggil', $hariIni);
}

// Pasien hanya dapat membatalkan antrian miliknya yang masih menunggu.
function batalkan_antrian(int $id, int $userId): void
{
    dengan_kunci(function () use ($id, $userId) {
        mysqli_execute_query(db(),
            "UPDATE tbl_pendaftaran SET status = 'batal' WHERE id = ? AND user_id = ? AND status = 'menunggu' AND tanggal_layanan >= ?",
            [$id, $userId, date('Y-m-d')]);
        if (!mysqli_affected_rows(db())) {
            throw new AturanDilanggar('Pendaftaran ini tidak dapat dibatalkan.');
        }
    });
}

// Nomor yang sedang dipanggil dan jumlah yang menunggu, per poliklinik.
function papan_antrian(string $tanggal): array
{
    $papan = array_fill_keys(nama_poli_aktif(), ['dipanggil' => null, 'menunggu' => 0]);
    foreach (semua(
        "SELECT poliklinik, MAX(IF(status = 'dipanggil', nomor_antrian, NULL)) AS dipanggil, SUM(status = 'menunggu') AS menunggu
         FROM tbl_pendaftaran WHERE tanggal_layanan = ? GROUP BY poliklinik", [$tanggal]
    ) as $b) {
        if (isset($papan[$b['poliklinik']])) {
            $papan[$b['poliklinik']] = [
                'dipanggil' => $b['dipanggil'] === null ? null : (int) $b['dipanggil'],
                'menunggu' => (int) $b['menunggu'],
            ];
        }
    }
    return $papan;
}

// Pembatasan percobaan login.
function kunci_login(string $email): string
{
    return hash('sha256', strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function login_diblokir(string $email): bool
{
    return (int) baris('SELECT COUNT(*) AS n FROM tbl_percobaan_login WHERE kunci = ? AND waktu > ?',
        [kunci_login($email), time() - 900])['n'] >= BATAS_GAGAL_LOGIN;
}

function catat_gagal_login(string $email): void
{
    mysqli_execute_query(db(), 'DELETE FROM tbl_percobaan_login WHERE waktu <= ?', [time() - 900]);
    mysqli_execute_query(db(), 'INSERT INTO tbl_percobaan_login (kunci, waktu) VALUES (?, ?)', [kunci_login($email), time()]);
}

// Mencegah rumus dijalankan saat berkas CSV dibuka di aplikasi lembar kerja.
function sel_csv(string $nilai): string
{
    return preg_match('/^[=+\-@\t\r]/', $nilai) ? "'" . $nilai : $nilai;
}
