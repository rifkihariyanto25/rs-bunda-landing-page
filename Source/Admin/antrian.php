<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_petugas();

$tanggal = isset($_GET['tanggal']) && is_string($_GET['tanggal']) && tanggal_valid($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$poli = isset($_GET['poli']) && is_string($_GET['poli']) && isset(POLIKLINIK[$_GET['poli']]) ? $_GET['poli'] : array_key_first(POLIKLINIK);
$kembali = 'antrian.php?' . http_build_query(['tanggal' => $tanggal, 'poli' => $poli]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) input('id');
    // Perubahan status yang diizinkan: tujuan => status asal.
    $asal = ['dipanggil' => 'menunggu', 'selesai' => 'dipanggil', 'tidak_hadir' => 'dipanggil'];
    $tujuan = input('status');
    $baris = mysqli_fetch_assoc(mysqli_execute_query(db(), 'SELECT poliklinik, tanggal_layanan, status FROM tbl_pendaftaran WHERE id = ?', [$id]));

    if (!$baris || !isset($asal[$tujuan]) || $baris['status'] !== $asal[$tujuan]) {
        flash('Status sudah berubah. Periksa daftar terbaru.');
    } elseif ($tujuan === 'dipanggil' && $baris['tanggal_layanan'] !== date('Y-m-d')) {
        flash('Pasien hanya dapat dipanggil pada tanggal kunjungannya.');
    } else {
        // Satu poliklinik hanya memanggil satu nomor pada satu waktu.
        if ($tujuan === 'dipanggil') {
            mysqli_execute_query(db(),
                "UPDATE tbl_pendaftaran SET status = 'selesai' WHERE poliklinik = ? AND tanggal_layanan = ? AND status = 'dipanggil'",
                [$baris['poliklinik'], $baris['tanggal_layanan']]);
        }
        mysqli_execute_query(db(), 'UPDATE tbl_pendaftaran SET status = ? WHERE id = ?', [$tujuan, $id]);
        flash('Status diperbarui: ' . STATUS[$tujuan] . '.');
    }
    redirect($kembali);
}

$daftar = mysqli_fetch_all(mysqli_execute_query(db(),
    'SELECT * FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ? ORDER BY nomor_antrian', [$tanggal, $poli]), MYSQLI_ASSOC);

function tombol_status(int $id, string $status, string $label, string $kelas = ''): void
{
    echo '<form method="post">' . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="status" value="' . $status . '">'
        . '<button type="submit" class="btn btn-kecil ' . $kelas . '">' . $label . '</button></form>';
}

halaman_awal('Kelola antrian', 'petugas');
?>
<div class="wadah">
    <h1>Kelola antrian</h1>
    <form method="get" class="saring">
        <label>Tanggal <input type="date" name="tanggal" value="<?= e($tanggal) ?>"></label>
        <label>Poliklinik
            <select name="poli">
                <?php foreach (array_keys(POLIKLINIK) as $p): ?>
                    <option<?= $p === $poli ? ' selected' : '' ?>><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn">Tampilkan</button>
    </form>
    <p class="pengantar"><?= e($poli) ?>, <?= e(format_tanggal($tanggal)) ?>. <?= count($daftar) ?> pendaftaran.</p>
<?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada pendaftaran untuk poliklinik dan tanggal ini. Pilih jadwal lain di atas.</p></div>
<?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Daftar antrian">
        <table>
            <thead><tr><th scope="col">Antrian</th><th scope="col">Pasien</th><th scope="col">Rekam medik</th><th scope="col">Handphone</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): $id = (int) $d['id']; ?>
                <tr>
                    <td><strong><?= e(kode_antrian($poli, (int) $d['nomor_antrian'])) ?></strong></td>
                    <td><?= e($d['nama']) ?></td>
                    <td><?= e($d['rekam_medik'] ?: 'Pasien baru') ?></td>
                    <td><?= e($d['telepon']) ?></td>
                    <td><span class="status status-<?= e($d['status']) ?>"><?= e(STATUS[$d['status']]) ?></span></td>
                    <td><div class="aksi">
                        <?php
                        if ($d['status'] === 'menunggu' && $tanggal === date('Y-m-d')) {
                            tombol_status($id, 'dipanggil', 'Panggil');
                        } elseif ($d['status'] === 'dipanggil') {
                            tombol_status($id, 'selesai', 'Selesai');
                            tombol_status($id, 'tidak_hadir', 'Tidak hadir', 'btn-garis');
                        }
                        ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
