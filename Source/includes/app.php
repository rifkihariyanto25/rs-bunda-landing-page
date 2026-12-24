<?php
date_default_timezone_set('Asia/Jakarta');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

// Daftar poliklinik beserta kode nomor antrian.
const POLIKLINIK = [
    'Poli Mata' => 'A', 'Poli Dalam' => 'B', 'Poli THT' => 'C', 'Poli Jantung' => 'D',
    'Poli Kandungan' => 'E', 'Poli Anak' => 'F', 'Poli Bedah' => 'G', 'Poli Paru' => 'H',
];
const JENIS_PENDAFTARAN = ['Pasien Baru', 'Pasien Lama'];
const STATUS = [
    'menunggu' => 'Menunggu', 'dipanggil' => 'Sedang dipanggil', 'selesai' => 'Selesai',
    'tidak_hadir' => 'Tidak hadir', 'batal' => 'Dibatalkan',
];
const BATAS_HARI = 30; // Pendaftaran dibuka sampai 30 hari ke depan.

// Nilai bawaan sesuai XAMPP. Di server lain, atur lewat environment variable.
function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = mysqli_connect(
                getenv('DB_HOST') ?: 'localhost',
                getenv('DB_USER') ?: 'root',
                getenv('DB_PASS') ?: '',
                getenv('DB_NAME') ?: 'dbbunda'
            );
            mysqli_set_charset($conn, 'utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die('Gagal terhubung dengan database.');
        }
    }
    return $conn;
}

function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function redirect(string $tujuan): void
{
    header('Location: ' . $tujuan);
    exit;
}

function input(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function pengguna(): ?array
{
    static $data = false;
    if ($data === false) {
        $data = empty($_SESSION['user_id']) ? null : mysqli_fetch_assoc(mysqli_execute_query(db(),
            'SELECT id, fullname, telepon, peran FROM tbl_user WHERE id = ?', [$_SESSION['user_id']]));
    }
    return $data;
}

// Menyimpan halaman tujuan agar pengguna kembali ke sana setelah masuk.
function wajib_login(): array
{
    $user = pengguna();
    if (!$user) {
        $_SESSION['tujuan'] = $_SERVER['REQUEST_URI'];
        redirect('../Login-register-form/login.php');
    }
    return $user;
}

function wajib_petugas(): array
{
    $user = wajib_login();
    if ($user['peran'] !== 'petugas') {
        http_response_code(403);
        die('Halaman ini hanya untuk petugas.');
    }
    return $user;
}

function masuk(int $id, string $peran = 'pasien'): void
{
    $tujuan = $_SESSION['tujuan'] ?? '';
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    unset($_SESSION['tujuan']);
    // Hanya path lokal yang diterima sebagai tujuan.
    if (preg_match('#^/(?![/\\\\])#', $tujuan)) {
        redirect($tujuan);
    }
    redirect($peran === 'petugas' ? '../Admin/antrian.php' : '../Pendaftaran/formpendaftaran.php');
}

function kode_antrian(string $poli, int $nomor): string
{
    return (POLIKLINIK[$poli] ?? '') . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
}

// Nomor yang sedang dipanggil dan jumlah yang menunggu, per poliklinik.
function papan_antrian(string $tanggal): array
{
    $papan = [];
    foreach (POLIKLINIK as $poli => $kode) {
        $papan[$poli] = ['dipanggil' => null, 'menunggu' => 0];
    }
    $baris = mysqli_execute_query(db(),
        "SELECT poliklinik, MAX(IF(status = 'dipanggil', nomor_antrian, NULL)) AS dipanggil, SUM(status = 'menunggu') AS menunggu
         FROM tbl_pendaftaran WHERE tanggal_layanan = ? GROUP BY poliklinik", [$tanggal]);
    foreach ($baris as $b) {
        if (isset($papan[$b['poliklinik']])) {
            $papan[$b['poliklinik']] = [
                'dipanggil' => $b['dipanggil'] === null ? null : (int) $b['dipanggil'],
                'menunggu' => (int) $b['menunggu'],
            ];
        }
    }
    return $papan;
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function cek_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token)
        || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        die('Akses dilarang. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(?string $pesan = null): ?string
{
    if ($pesan !== null) {
        $_SESSION['flash'] = $pesan;
        return null;
    }
    $isi = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $isi;
}

function tanggal_valid(string $t): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

function format_tanggal(string $t): string
{
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $w = strtotime($t);
    return $hari[date('w', $w)] . ', ' . date('j', $w) . ' ' . $bulan[(int) date('n', $w)] . ' ' . date('Y', $w);
}
