<?php
date_default_timezone_set('Asia/Jakarta');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

// Daftar poliklinik beserta kode nomor antrian.
const POLIKLINIK = [
    'Poli Mata' => 'A', 'Poli Dalam' => 'B', 'Poli THT' => 'C', 'Poli Jantung' => 'D',
    'Poli Kandungan' => 'E', 'Poli Anak' => 'F', 'Poli Bedah' => 'G', 'Poli Paru' => 'H',
];
const JENIS_PENDAFTARAN = ['Pasien Baru', 'Pasien Lama'];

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

function wajib_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('../Login-register-form/login.php');
    }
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
    return date('d-m-Y', strtotime($t));
}
