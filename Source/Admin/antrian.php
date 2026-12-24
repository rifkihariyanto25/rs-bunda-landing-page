<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_petugas();

$daftarPoli = nama_poli_aktif();
$tanggal = tanggal_valid(ambil('tanggal')) ? ambil('tanggal') : date('Y-m-d');
$poli = in_array(ambil('poli'), $daftarPoli, true) ? ambil('poli') : ($daftarPoli[0] ?? '');
$cari = ambil('cari');
$hariIni = $tanggal === date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        $aksi = input('aksi');
        if ($aksi === 'berikutnya') {
            panggil_berikutnya($poli);
            flash('Pasien berikutnya dipanggil.');
        } elseif ($aksi === 'rekam') {
            $rm = input('rekam_medik');
            if ($rm === '' || mb_strlen($rm) > 20) {
                throw new AturanDilanggar('Nomor rekam medik berisi 1 sampai 20 karakter.');
            }
            mysqli_execute_query(db(), 'UPDATE tbl_pendaftaran SET rekam_medik = ? WHERE id = ?', [$rm, (int) input('id')]);
            flash('Nomor rekam medik disimpan.');
        } else {
            ubah_status((int) input('id'), input('status'));
            flash('Status diperbarui.');
        }
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
    redirect('antrian.php?' . http_build_query(['tanggal' => $tanggal, 'poli' => $poli, 'cari' => $cari]));
}

$pola = '%' . addcslashes($cari, '%_\\') . '%';
$daftar = semua(
    'SELECT * FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND poliklinik = ? AND (nama LIKE ? OR rekam_medik LIKE ?) ORDER BY nomor_antrian',
    [$tanggal, $poli, $pola, $pola]
);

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
                <?php foreach ($daftarPoli as $p): ?><option<?= $p === $poli ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Cari pasien <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Nama atau rekam medik"></label>
        <button type="submit" class="btn btn-garis">Tampilkan</button>
    </form>
    <p class="pengantar"><?= e($poli) ?>, <?= e(format_tanggal($tanggal)) ?>. <?= count($daftar) ?> pendaftaran.</p>
    <?php if ($hariIni): ?>
        <form method="post" class="blok-bawah"><?= csrf_field() ?><input type="hidden" name="aksi" value="berikutnya">
            <button type="submit" class="btn">Panggil berikutnya</button></form>
    <?php endif; ?>
<?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada pendaftaran yang cocok. Ubah saringan di atas.</p></div>
<?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Daftar antrian">
        <table>
            <thead><tr><th scope="col">Antrian</th><th scope="col">Pasien</th><th scope="col">Dokter</th><th scope="col">Rekam medik</th><th scope="col">Handphone</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $d): $id = (int) $d['id']; ?>
                <tr>
                    <td><strong><?= e(kode_antrian($poli, (int) $d['nomor_antrian'])) ?></strong></td>
                    <td><?= e($d['nama']) ?></td>
                    <td><?= e($d['dokter']) ?></td>
                    <td>
                        <?php if ($d['rekam_medik'] !== ''): ?><?= e($d['rekam_medik']) ?>
                        <?php else: ?>
                            <form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="rekam"><input type="hidden" name="id" value="<?= $id ?>">
                                <input type="text" name="rekam_medik" maxlength="20" required class="input-kecil" aria-label="Nomor rekam medik <?= e($d['nama']) ?>">
                                <button type="submit" class="btn btn-kecil btn-garis">Simpan</button></form>
                        <?php endif; ?>
                    </td>
                    <td><?= e($d['telepon']) ?></td>
                    <td><span class="status status-<?= e($d['status']) ?>"><?= e(STATUS[$d['status']]) ?></span></td>
                    <td><div class="aksi">
                        <?php
                        if ($d['status'] === 'menunggu') {
                            if ($hariIni) {
                                tombol_status($id, 'dipanggil', 'Panggil');
                            }
                            tombol_status($id, 'batal', 'Batalkan', 'btn-garis');
                        } elseif ($d['status'] === 'dipanggil' && $hariIni) {
                            tombol_status($id, 'selesai', 'Selesai');
                            tombol_status($id, 'tidak_hadir', 'Tidak hadir', 'btn-garis');
                        } elseif ($d['status'] === 'tidak_hadir' && $hariIni) {
                            tombol_status($id, 'menunggu', 'Kembalikan ke antrian', 'btn-garis');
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
