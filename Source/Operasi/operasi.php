<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('perawat', 'dokter', 'petugas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proses_form(function () {
        if (input('aksi') === 'status') {
            if (!in_array(input('status'), ['selesai', 'batal'], true)) {
                throw new AturanDilanggar('Status tidak dikenal.');
            }
            mysqli_execute_query(db(), "UPDATE tbl_operasi SET status = ? WHERE id = ? AND status = 'dijadwalkan'", [input('status'), (int) input('id')]);
            catat('status operasi', (int) input('id') . ' ' . input('status'));
        } else {
            jadwalkan_operasi(baca_isian_pasien(), (int) input('dokter_id'), input('ruang'), input('mulai'), (int) input('menit'), input('tindakan'));
        }
    }, 'Jadwal operasi disimpan.', 'operasi.php');
}

$daftar = semua('SELECT o.*, p.nama, p.no_rm, d.nama AS dokter FROM tbl_operasi o JOIN tbl_pasien p ON p.id = o.pasien_id
                 JOIN tbl_dokter d ON d.id = o.dokter_id WHERE o.selesai >= CURDATE() ORDER BY o.mulai');
halaman_awal('Jadwal operasi', 'operasi');
?>
<div class="wadah">
    <h1>Jadwal operasi</h1>
    <?php if (!$daftar): ?><div class="kosong"><p>Belum ada operasi terjadwal.</p></div>
    <?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Jadwal operasi"><table>
        <thead><tr><th scope="col">Waktu</th><th scope="col">Ruang</th><th scope="col">Pasien</th><th scope="col">Tindakan</th><th scope="col">Dokter</th><th scope="col">Status</th></tr></thead>
        <tbody><?php foreach ($daftar as $o): ?>
            <tr><td><?= e(substr($o['mulai'], 0, 16)) ?> sampai <?= e(substr($o['selesai'], 11, 5)) ?></td><td><?= e($o['ruang']) ?></td><td><?= e($o['nama']) ?>, <?= e($o['no_rm']) ?></td><td><?= e($o['tindakan']) ?></td><td><?= e($o['dokter']) ?></td>
            <td><?php if ($o['status'] === 'dijadwalkan'): ?>
                <form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                    <button type="submit" name="status" value="selesai" class="btn btn-kecil">Selesai</button><button type="submit" name="status" value="batal" class="btn btn-kecil btn-garis">Batalkan</button></form>
            <?php else: ?><?= e($o['status']) ?><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <section class="blok">
        <h2>Jadwalkan operasi</h2>
        <form method="post" class="form panel"><?= csrf_field() ?><?= isian_pasien() ?>
            <label>Dokter <select name="dokter_id" required><?php foreach (semua('SELECT id, nama FROM tbl_dokter WHERE aktif = 1 ORDER BY nama') as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['nama']) ?></option><?php endforeach; ?></select></label>
            <div class="dua">
                <label>Ruang <input type="text" name="ruang" maxlength="30" required></label>
                <label>Mulai <input type="datetime-local" name="mulai" required></label>
                <label>Durasi (menit) <input type="number" name="menit" min="15" max="1440" value="60" required></label>
                <label>Tindakan <input type="text" name="tindakan" maxlength="200" required></label>
            </div>
            <button type="submit" class="btn">Simpan jadwal</button>
        </form>
    </section>
</div>
<?php halaman_akhir(); ?>
