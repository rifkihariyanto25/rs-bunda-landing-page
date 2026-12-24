<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_peran('dokter');
$dokter = dokter_dari_akun((int) $user['id']);

if ($dokter && $_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        $id = (int) input('id');
        if (input('aksi') === 'berikutnya') {
            $p = baris("SELECT x.id FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id
                        WHERE j.dokter_id = ? AND x.tanggal_layanan = ? AND x.status = 'menunggu' ORDER BY x.nomor_antrian LIMIT 1", [$dokter['id'], date('Y-m-d')]);
            if (!$p) {
                throw new AturanDilanggar('Tidak ada pasien yang menunggu.');
            }
            if (baris("SELECT 1 AS a FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id
                       WHERE j.dokter_id = ? AND x.tanggal_layanan = ? AND x.status = 'dipanggil'", [$dokter['id'], date('Y-m-d')])) {
                throw new AturanDilanggar('Simpan pemeriksaan pasien yang sedang dipanggil terlebih dahulu.');
            }
            ubah_status((int) $p['id'], 'dipanggil');
        } elseif (input('aksi') === 'tidak_hadir' && pasien_dokter($id, (int) $dokter['id'])) {
            ubah_status($id, 'tidak_hadir');
        }
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    }
    redirect('antrian.php');
}

$daftar = $dokter ? semua(
    'SELECT x.* FROM tbl_pendaftaran x JOIN tbl_jadwal j ON j.id = x.jadwal_id
     WHERE j.dokter_id = ? AND x.tanggal_layanan = ? AND x.status <> \'batal\' ORDER BY x.nomor_antrian', [$dokter['id'], date('Y-m-d')]) : [];

halaman_awal('Pasien saya', 'periksa');
?>
<div class="wadah">
    <h1>Pasien saya</h1>
<?php if (!$dokter): ?>
    <div class="kosong"><p>Akun ini belum dihubungkan dengan data dokter. Minta admin mengaturnya di menu Pengguna.</p></div>
<?php else: ?>
    <p class="pengantar"><?= e($dokter['nama']) ?>, <?= e($dokter['poli']) ?>, <?= e(format_tanggal(date('Y-m-d'))) ?></p>
    <form method="post" class="blok-bawah"><?= csrf_field() ?><input type="hidden" name="aksi" value="berikutnya">
        <button type="submit" class="btn">Panggil berikutnya</button></form>
    <?php if (!$daftar): ?>
        <div class="kosong"><p>Belum ada pasien terdaftar untuk Anda hari ini.</p></div>
    <?php else: ?>
    <div class="tabel" tabindex="0" role="region" aria-label="Pasien hari ini"><table>
        <thead><tr><th scope="col">Antrian</th><th scope="col">Pasien</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $d): ?>
            <tr>
                <td><strong><?= e(kode_antrian($d['poliklinik'], (int) $d['nomor_antrian'])) ?></strong></td>
                <td><?= e($d['nama']) ?></td>
                <td><span class="status status-<?= e($d['status']) ?>"><?= e(STATUS[$d['status']]) ?></span></td>
                <td><div class="aksi">
                    <?php if ($d['status'] === 'dipanggil'): ?>
                        <a class="btn btn-kecil" href="periksa.php?id=<?= (int) $d['id'] ?>">Periksa</a>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="tidak_hadir"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" class="btn btn-kecil btn-garis">Tidak hadir</button></form>
                    <?php elseif ($d['status'] === 'selesai'): ?>
                        <?php foreach (dokumen_tersedia((int) $d['id']) as $jenis => $label): if ($jenis !== 'struk'): ?>
                            <a class="btn btn-kecil btn-garis" href="../Cetak/cetak.php?jenis=<?= $jenis ?>&amp;id=<?= (int) $d['id'] ?>"><?= $label ?></a>
                        <?php endif; endforeach; ?>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php halaman_akhir(); ?>
