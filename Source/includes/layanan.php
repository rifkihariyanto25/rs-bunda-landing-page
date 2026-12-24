<?php
// Aturan pemeriksaan dokter, pembayaran, dan penyerahan obat.

function dokter_dari_akun(int $userId): ?array
{
    return baris('SELECT d.id, d.nama, p.nama AS poli FROM tbl_dokter d JOIN tbl_poli p ON p.id = d.poli_id WHERE d.user_id = ? AND d.aktif = 1', [$userId]);
}

// Pendaftaran milik dokter tertentu, dicocokkan lewat jadwal praktiknya.
function pasien_dokter(int $pendaftaranId, int $dokterId): ?array
{
    return baris('SELECT x.* FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id WHERE x.id = ? AND j.dokter_id = ?', [$pendaftaranId, $dokterId]);
}

function transaksi(callable $aksi): mixed
{
    return dengan_kunci(function () use ($aksi) {
        mysqli_begin_transaction(db());
        try {
            $hasil = $aksi();
            mysqli_commit(db());
            return $hasil;
        } catch (Throwable $ex) {
            mysqli_rollback(db());
            throw $ex;
        }
    });
}

// Menyimpan hasil pemeriksaan dan resep, lalu menyelesaikan antrian.
// $resep berisi daftar ['obat_id' => int, 'jumlah' => int, 'aturan' => string].
function simpan_pemeriksaan(int $userId, int $pendaftaranId, array $isi, array $resep): void
{
    $dokter = dokter_dari_akun($userId);
    if (!$dokter) {
        throw new AturanDilanggar('Akun ini belum dihubungkan dengan data dokter.');
    }
    if ($isi['keluhan'] === '' || $isi['diagnosis'] === '') {
        throw new AturanDilanggar('Keluhan dan diagnosis wajib diisi.');
    }
    if (mb_strlen($isi['keluhan'] . $isi['diagnosis'] . $isi['tindakan']) > 5000
        || mb_strlen($isi['rujukan_tujuan']) > 150 || mb_strlen($isi['rujukan_alasan']) > 500) {
        throw new AturanDilanggar('Isian terlalu panjang.');
    }
    if (($isi['rujukan_tujuan'] === '') !== ($isi['rujukan_alasan'] === '')) {
        throw new AturanDilanggar('Rujukan membutuhkan tujuan dan alasan.');
    }
    if ($isi['biaya_tindakan'] < 0 || $isi['biaya_tindakan'] > 1000000000) {
        throw new AturanDilanggar('Biaya tindakan tidak valid.');
    }

    $icd = $isi['icd_kode'] ?? '';
    if ($icd !== '' && !baris('SELECT 1 AS a FROM tbl_icd WHERE kode = ?', [$icd])) {
        throw new AturanDilanggar('Kode ICD-10 tidak dikenal.');
    }
    $order = array_unique(array_map('intval', $isi['penunjang'] ?? []));

    transaksi(function () use ($userId, $dokter, $pendaftaranId, $isi, $resep, $icd, $order) {
        $p = pasien_dokter($pendaftaranId, (int) $dokter['id']);
        if (!$p || $p['status'] !== 'dipanggil') {
            throw new AturanDilanggar('Hanya pasien Anda yang sedang dipanggil yang dapat diperiksa.');
        }
        mysqli_execute_query(db(),
            'INSERT INTO tbl_pemeriksaan (pendaftaran_id, dokter_user_id, keluhan, diagnosis, tindakan, biaya_tindakan, rujukan_tujuan, rujukan_alasan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$pendaftaranId, $userId, $isi['keluhan'], $isi['diagnosis'], $isi['tindakan'], $isi['biaya_tindakan'], $isi['rujukan_tujuan'], $isi['rujukan_alasan']]);
        $pemeriksaanId = mysqli_insert_id(db());
        mysqli_execute_query(db(), 'UPDATE tbl_pemeriksaan SET icd_kode = ? WHERE id = ?', [$icd, $pemeriksaanId]);
        foreach ($order as $jenisId) {
            $j = baris('SELECT * FROM tbl_penunjang_jenis WHERE id = ?', [$jenisId]);
            if (!$j) {
                throw new AturanDilanggar('Jenis pemeriksaan penunjang tidak dikenal.');
            }
            mysqli_execute_query(db(), 'INSERT INTO tbl_penunjang (pendaftaran_id, jenis_id, nama, tarif) VALUES (?, ?, ?, ?)',
                [$pendaftaranId, $j['id'], $j['nama'], $j['tarif']]);
        }
        foreach ($resep as $r) {
            $obat = baris('SELECT * FROM tbl_obat WHERE id = ? AND aktif = 1', [$r['obat_id']]);
            if (!$obat || $r['jumlah'] < 1 || $r['jumlah'] > 1000 || $r['aturan'] === '' || mb_strlen($r['aturan']) > 100) {
                throw new AturanDilanggar('Lengkapi setiap baris resep: obat, jumlah, dan aturan pakai.');
            }
            mysqli_execute_query(db(),
                'INSERT INTO tbl_resep (pemeriksaan_id, obat_id, nama_obat, satuan, harga, jumlah, aturan_pakai) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$pemeriksaanId, $obat['id'], $obat['nama'], $obat['satuan'], $obat['harga'], $r['jumlah'], $r['aturan']]);
        }
        mysqli_execute_query(db(), "UPDATE tbl_pendaftaran SET status = 'selesai' WHERE id = ?", [$pendaftaranId]);
        catat('pemeriksaan', 'pendaftaran ' . $pendaftaranId);
    });
}

function rincian_resep(int $pemeriksaanId): array
{
    return semua('SELECT * FROM tbl_resep WHERE pemeriksaan_id = ? ORDER BY id', [$pemeriksaanId]);
}

// Tagihan dihitung di server dari tarif poli, biaya tindakan, dan harga resep.
function tagihan(int $pendaftaranId): ?array
{
    $p = baris(
        'SELECT m.id AS pemeriksaan_id, m.biaya_tindakan, COALESCE(po.tarif, 0) AS biaya_konsultasi
         FROM tbl_pemeriksaan m JOIN tbl_pendaftaran x ON x.id = m.pendaftaran_id
         LEFT JOIN tbl_poli po ON po.nama = x.poliklinik WHERE m.pendaftaran_id = ?', [$pendaftaranId]);
    if (!$p) {
        return null;
    }
    $obat = 0;
    foreach (rincian_resep((int) $p['pemeriksaan_id']) as $r) {
        $obat += $r['harga'] * $r['jumlah'];
    }
    $t = [
        'biaya_konsultasi' => (int) $p['biaya_konsultasi'],
        'biaya_tindakan' => (int) $p['biaya_tindakan'],
        'biaya_obat' => $obat,
        'biaya_penunjang' => (int) baris('SELECT COALESCE(SUM(tarif), 0) AS n FROM tbl_penunjang WHERE pendaftaran_id = ?', [$pendaftaranId])['n'],
    ];
    return $t + ['total' => array_sum($t), 'pemeriksaan_id' => (int) $p['pemeriksaan_id']];
}

// $totalDilihat mencegah kasir mencatat pembayaran atas angka yang sudah berubah.
function bayar(int $pendaftaranId, string $metode, int $diterima, int $totalDilihat, int $kasirId): void
{
    if (!isset(METODE[$metode])) {
        throw new AturanDilanggar('Pilih metode pembayaran.');
    }
    transaksi(function () use ($pendaftaranId, $metode, $diterima, $totalDilihat, $kasirId) {
        $t = tagihan($pendaftaranId);
        if (!$t) {
            throw new AturanDilanggar('Pasien belum diperiksa.');
        }
        if (baris('SELECT 1 AS a FROM tbl_pembayaran WHERE pendaftaran_id = ?', [$pendaftaranId])) {
            throw new AturanDilanggar('Tagihan ini sudah dibayar.');
        }
        if ($t['total'] !== $totalDilihat) {
            throw new AturanDilanggar('Tagihan berubah. Periksa kembali rinciannya.');
        }
        // Pasien dengan penjamin tidak membayar di kasir.
        $penjamin = baris('SELECT penjamin FROM tbl_pendaftaran WHERE id = ?', [$pendaftaranId])['penjamin'];
        if ($penjamin !== 'umum') {
            $metode = 'penjamin';
        } elseif ($metode === 'penjamin') {
            throw new AturanDilanggar('Pasien umum tidak memiliki penjamin.');
        }
        // Nontunai dicatat sebesar total. Uang tunai harus mencukupi.
        $terima = $metode === 'tunai' ? $diterima : $t['total'];
        if ($terima < $t['total'] || $terima > 2000000000) {
            throw new AturanDilanggar('Uang yang diterima kurang dari total tagihan.');
        }
        mysqli_execute_query(db(),
            'INSERT INTO tbl_pembayaran (pendaftaran_id, biaya_konsultasi, biaya_tindakan, biaya_obat, biaya_penunjang, total, metode, diterima, kasir_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$pendaftaranId, $t['biaya_konsultasi'], $t['biaya_tindakan'], $t['biaya_obat'], $t['biaya_penunjang'], $t['total'], $metode, $terima, $kasirId]);
        notifikasi((int) baris('SELECT user_id FROM tbl_pendaftaran WHERE id = ?', [$pendaftaranId])['user_id'], 'Pembayaran ' . rupiah($t['total']) . ' tercatat. Struk dapat dicetak.');
        catat('pembayaran', 'pendaftaran ' . $pendaftaranId . ', ' . rupiah($t['total']));
    });
}

// Obat diserahkan setelah dibayar. Stok berkurang pada saat itu.
function serahkan_obat(int $pemeriksaanId): void
{
    transaksi(function () use ($pemeriksaanId) {
        $m = baris('SELECT m.obat_diserahkan, b.id AS lunas FROM tbl_pemeriksaan m
                    LEFT JOIN tbl_pembayaran b ON b.pendaftaran_id = m.pendaftaran_id WHERE m.id = ?', [$pemeriksaanId]);
        if (!$m || $m['lunas'] === null) {
            throw new AturanDilanggar('Obat diserahkan setelah tagihan dibayar.');
        }
        if ($m['obat_diserahkan'] !== null) {
            throw new AturanDilanggar('Obat ini sudah diserahkan.');
        }
        foreach (rincian_resep($pemeriksaanId) as $r) {
            mysqli_execute_query(db(), 'UPDATE tbl_obat SET stok = stok - ? WHERE id = ? AND stok >= ?', [$r['jumlah'], $r['obat_id'], $r['jumlah']]);
            if (!mysqli_affected_rows(db())) {
                throw new AturanDilanggar('Stok ' . $r['nama_obat'] . ' tidak cukup.');
            }
        }
        mysqli_execute_query(db(), 'UPDATE tbl_pemeriksaan SET obat_diserahkan = NOW() WHERE id = ?', [$pemeriksaanId]);
        catat('serah obat', 'pemeriksaan ' . $pemeriksaanId);
    });
}

function isi_hasil(int $id, string $hasil, int $petugasId): void
{
    if ($hasil === '' || mb_strlen($hasil) > 5000) {
        throw new AturanDilanggar('Isi hasil pemeriksaan (maksimal 5000 karakter).');
    }
    mysqli_execute_query(db(), 'UPDATE tbl_penunjang SET hasil = ?, petugas_id = ?, selesai = NOW() WHERE id = ? AND selesai IS NULL', [$hasil, $petugasId, $id]);
    if (!mysqli_affected_rows(db())) {
        throw new AturanDilanggar('Hasil sudah diisi.');
    }
    $x = baris('SELECT x.user_id, u.nama FROM tbl_penunjang u JOIN tbl_pendaftaran x ON x.id = u.pendaftaran_id WHERE u.id = ?', [$id]);
    notifikasi((int) $x['user_id'], 'Hasil ' . $x['nama'] . ' sudah tersedia.');
    catat('hasil penunjang', 'order ' . $id);
}

// Siapa boleh mencetak apa. Kasir tidak melihat diagnosis.
function boleh_cetak(string $jenis, array $pendaftaran, array $user): bool
{
    $peran = ['struk' => ['kasir'], 'resep' => ['apoteker'], 'rujukan' => ['petugas'], 'hasil' => ['lab']][$jenis] ?? null;
    if ($peran === null) {
        return false;
    }
    if (adalah_admin($user) || in_array($user['peran'], $peran, true)) {
        return true;
    }
    if ($user['peran'] === 'pasien') {
        return (int) $pendaftaran['user_id'] === (int) $user['id'];
    }
    $dokter = $user['peran'] === 'dokter' && $jenis !== 'struk' ? dokter_dari_akun((int) $user['id']) : null;
    return $dokter !== null && pasien_dokter((int) $pendaftaran['id'], (int) $dokter['id']) !== null;
}

function dokumen_tersedia(int $pendaftaranId): array
{
    $m = baris('SELECT id, rujukan_tujuan FROM tbl_pemeriksaan WHERE pendaftaran_id = ?', [$pendaftaranId]);
    $dok = [];
    if (baris('SELECT 1 AS a FROM tbl_pembayaran WHERE pendaftaran_id = ?', [$pendaftaranId])) {
        $dok['struk'] = 'Cetak struk';
    }
    if ($m && rincian_resep((int) $m['id'])) {
        $dok['resep'] = 'Cetak resep';
    }
    if ($m && $m['rujukan_tujuan'] !== '') {
        $dok['rujukan'] = 'Cetak rujukan';
    }
    if (baris('SELECT 1 AS a FROM tbl_penunjang WHERE pendaftaran_id = ? AND selesai IS NOT NULL', [$pendaftaranId])) {
        $dok['hasil'] = 'Cetak hasil penunjang';
    }
    return $dok;
}
