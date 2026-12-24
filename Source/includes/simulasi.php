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
