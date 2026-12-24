<?php
date_default_timezone_set('Asia/Jakarta');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
if (!empty($_SESSION['user_id']) && time() - ($_SESSION['terakhir'] ?? time()) > 3600) {
    $_SESSION = [];
}
$_SESSION['terakhir'] = time();

const JENIS_PENDAFTARAN = ['Pasien Baru', 'Pasien Lama'];
const STATUS = [
    'menunggu' => 'Menunggu', 'dipanggil' => 'Sedang dipanggil', 'selesai' => 'Selesai',
    'tidak_hadir' => 'Tidak hadir', 'batal' => 'Dibatalkan',
];
const BATAS_HARI = 30; // Pendaftaran dibuka sampai 30 hari ke depan.
const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const BATAS_DIAM = 3600; // Sesi berakhir setelah 1 jam tanpa aktivitas.
const BATAS_GAGAL_LOGIN = 5; // per 15 menit untuk satu email dan alamat IP
const PERAN = ['pasien', 'petugas', 'dokter', 'kasir', 'apoteker', 'perawat', 'lab', 'admin', 'superadmin'];
const HALAMAN_PERAN = [
    'petugas' => '../Admin/antrian.php', 'admin' => '../Admin/antrian.php', 'dokter' => '../Dokter/antrian.php',
    'superadmin' => '../Super/audit.php', 'perawat' => '../Perawat/triase.php', 'lab' => '../Penunjang/penunjang.php',
    'kasir' => '../Kasir/kasir.php', 'apoteker' => '../Farmasi/farmasi.php', 'pasien' => '../Pendaftaran/formpendaftaran.php',
];
const LEVEL_IGD = [1 => 'Merah (gawat darurat)', 2 => 'Kuning (darurat)', 3 => 'Hijau (tidak darurat)', 4 => 'Hitam (meninggal)'];
const METODE = ['tunai' => 'Tunai', 'transfer' => 'Transfer bank', 'qris' => 'QRIS', 'penjamin' => 'Ditanggung penjamin'];
const PENJAMIN = ['umum' => 'Umum (bayar sendiri)', 'bpjs' => 'BPJS Kesehatan (simulasi)', 'asuransi' => 'Asuransi (simulasi)'];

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
            'SELECT id, fullname, email, telepon, peran FROM tbl_user WHERE id = ? AND aktif = 1', [$_SESSION['user_id']]));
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

function petugas(?array $user): bool
{
    return $user !== null && in_array($user['peran'], ['petugas', 'admin', 'superadmin'], true);
}

function wajib_petugas(): array
{
    $user = wajib_login();
    if (!petugas($user)) {
        http_response_code(403);
        die('Halaman ini hanya untuk petugas.');
    }
    return $user;
}

function adalah_admin(?array $user): bool
{
    return $user !== null && in_array($user['peran'], ['admin', 'superadmin'], true);
}

function wajib_superadmin(): array
{
    $user = wajib_login();
    if ($user['peran'] !== 'superadmin') {
        http_response_code(403);
        die('Halaman ini hanya untuk superadmin.');
    }
    return $user;
}

// Mencatat aktivitas penting untuk ditelusuri oleh superadmin.
function catat(string $aksi, string $detail = ''): void
{
    $user = PHP_SAPI === 'cli' ? null : pengguna();
    mysqli_execute_query(db(), 'INSERT INTO tbl_audit (user_id, nama, aksi, detail, ip) VALUES (?, ?, ?, ?, ?)',
        [$user['id'] ?? null, $user['fullname'] ?? 'sistem', $aksi, mb_substr($detail, 0, 255), $_SERVER['REMOTE_ADDR'] ?? '']);
}

function wajib_admin(): array
{
    $user = wajib_login();
    if (!adalah_admin($user)) {
        http_response_code(403);
        die('Halaman ini hanya untuk admin.');
    }
    return $user;
}

// Halaman untuk peran tertentu. Admin selalu diizinkan.
function wajib_peran(string ...$peran): array
{
    $user = wajib_login();
    if (!adalah_admin($user) && !in_array($user['peran'], $peran, true)) {
        http_response_code(403);
        die('Anda tidak memiliki akses ke halaman ini.');
    }
    return $user;
}

function rupiah(int $nilai): string
{
    return 'Rp' . number_format($nilai, 0, ',', '.');
}

// Membaca parameter GET berupa teks. Nilai selain teks dianggap kosong.
function ambil(string $nama): string
{
    $nilai = $_GET[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function masuk(int $id, string $peran = 'pasien'): void
{
    $tujuan = $_SESSION['tujuan'] ?? '';
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    catat('masuk');
    unset($_SESSION['tujuan']);
    // Hanya path lokal yang diterima sebagai tujuan.
    if (preg_match('#^/(?![/\\\\])#', $tujuan)) {
        redirect($tujuan);
    }
    redirect(HALAMAN_PERAN[$peran] ?? HALAMAN_PERAN['pasien']);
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

require_once __DIR__ . '/antrian.php';
require_once __DIR__ . '/layanan.php';
require_once __DIR__ . '/inap.php';
require_once __DIR__ . '/simulasi.php';
