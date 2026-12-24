<?php
// Peniruan layanan pihak ketiga untuk keperluan simulasi. Tidak ada data yang dikirim keluar.

// Pengganti BPJS dan asuransi. Nomor berakhiran 0 dianggap tidak aktif.
function verifikasi_penjamin(string $penjamin, string $nomor): ?string
{
    $pola = $penjamin === 'bpjs' ? '/^\d{13}$/' : '/^[A-Za-z0-9-]{5,30}$/';
    if (!preg_match($pola, $nomor)) {
        return $penjamin === 'bpjs' ? 'Nomor BPJS berisi 13 angka.' : 'Nomor polis berisi 5 sampai 30 karakter.';
    }
    return str_ends_with($nomor, '0') ? 'Simulasi: kepesertaan tidak aktif. Pilih Bayar sendiri atau periksa nomornya.' : null;
}

// Pengganti WhatsApp: pesan disimpan dan dibaca di dalam aplikasi.
function notifikasi(int $userId, string $pesan): void
{
    mysqli_execute_query(db(), 'INSERT INTO tbl_notifikasi (user_id, pesan) VALUES (?, ?)', [$userId, mb_substr($pesan, 0, 255)]);
}

function jumlah_notifikasi(int $userId): int
{
    return (int) baris('SELECT COUNT(*) AS n FROM tbl_notifikasi WHERE user_id = ? AND dibaca = 0', [$userId])['n'];
}

function belum_bayar(int $pendaftaranId): bool
{
    return tagihan($pendaftaranId) !== null && !baris('SELECT 1 AS a FROM tbl_pembayaran WHERE pendaftaran_id = ?', [$pendaftaranId]);
}

function obat_masuk(int $obatId, int $jumlah, int $hargaBeli, string $kedaluwarsa, string $pemasok): void
{
    if ($jumlah < 1 || $jumlah > 100000 || $hargaBeli < 0 || $hargaBeli > 100000000 || !tanggal_valid($kedaluwarsa)
        || $kedaluwarsa <= date('Y-m-d') || $pemasok === '' || mb_strlen($pemasok) > 100) {
        throw new AturanDilanggar('Periksa jumlah, harga, pemasok, dan tanggal kedaluwarsa yang belum lewat.');
    }
    transaksi(function () use ($obatId, $jumlah, $hargaBeli, $kedaluwarsa, $pemasok) {
        mysqli_execute_query(db(), 'UPDATE tbl_obat SET stok = stok + ? WHERE id = ?', [$jumlah, $obatId]);
        if (!mysqli_affected_rows(db())) {
            throw new AturanDilanggar('Obat tidak ditemukan.');
        }
        mysqli_execute_query(db(), 'INSERT INTO tbl_obat_masuk (obat_id, jumlah, harga_beli, kedaluwarsa, pemasok) VALUES (?, ?, ?, ?, ?)',
            [$obatId, $jumlah, $hargaBeli, $kedaluwarsa, $pemasok]);
        catat('obat masuk', 'obat ' . $obatId . ', ' . $jumlah);
    });
}

// Reset password. Email tidak dikirim, tetapi disimpan di kotak email simulasi.
function minta_reset(string $email): void
{
    $u = baris('SELECT id, email FROM tbl_user WHERE email = ? AND aktif = 1', [$email]);
    // Maksimal 3 permintaan per akun dalam 15 menit.
    if (!$u || (int) baris('SELECT COUNT(*) AS n FROM tbl_reset WHERE user_id = ? AND dibuat > NOW() - INTERVAL 15 MINUTE', [$u['id']])['n'] >= 3) {
        return;
    }
    $token = bin2hex(random_bytes(32));
    mysqli_execute_query(db(), 'INSERT INTO tbl_reset (user_id, token_hash, kedaluwarsa) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)', [$u['id'], hash('sha256', $token)]);
    mysqli_execute_query(db(), 'INSERT INTO tbl_email (tujuan, subjek, tautan) VALUES (?, ?, ?)', [$u['email'], 'Atur ulang password', '../Login-register-form/reset.php?token=' . $token]);
    catat('minta reset password', $u['email']);
}

function user_reset(string $token): ?int
{
    $r = baris('SELECT r.user_id FROM tbl_reset r JOIN tbl_user u ON u.id = r.user_id AND u.aktif = 1
                WHERE r.token_hash = ? AND r.dipakai = 0 AND r.kedaluwarsa > NOW()', [hash('sha256', $token)]);
    return $r ? (int) $r['user_id'] : null;
}

function reset_password(string $token, string $baru, string $ulang): void
{
    if (strlen($baru) < 8 || $baru !== $ulang) {
        throw new AturanDilanggar('Password minimal 8 karakter dan kedua isian harus sama.');
    }
    transaksi(function () use ($token, $baru) {
        $userId = user_reset($token);
        if (!$userId) {
            throw new AturanDilanggar('Tautan sudah tidak berlaku. Minta tautan baru.');
        }
        mysqli_execute_query(db(), 'UPDATE tbl_user SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $userId]);
        mysqli_execute_query(db(), 'UPDATE tbl_reset SET dipakai = 1 WHERE user_id = ?', [$userId]);
        $email = baris('SELECT email FROM tbl_user WHERE id = ?', [$userId])['email'];
        mysqli_execute_query(db(), 'DELETE FROM tbl_percobaan_login WHERE kunci = ?', [kunci_login($email)]);
        catat('reset password', $email);
    });
}
