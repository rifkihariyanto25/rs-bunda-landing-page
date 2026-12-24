<?php
require_once __DIR__ . '/../includes/layout.php';
wajib_admin();

// Data tidak dihapus, hanya dinonaktifkan, agar riwayat antrian tetap utuh.
function simpan_master(string $aksi): string
{
    $id = (int) input('id');
    switch ($aksi) {
        case 'poli':
            $nama = input('nama');
            $kode = strtoupper(input('kode'));
            if ($nama === '' || mb_strlen($nama) > 30 || !preg_match('/^[A-Z]{1,2}$/', $kode)) {
                throw new AturanDilanggar('Isi nama poliklinik dan kode 1 sampai 2 huruf.');
            }
            mysqli_execute_query(db(), 'INSERT INTO tbl_poli (nama, kode) VALUES (?, ?)', [$nama, $kode]);
            return 'Poliklinik ditambahkan.';
        case 'dokter':
            $nama = input('nama');
            if ($nama === '' || mb_strlen($nama) > 100 || !baris('SELECT 1 AS a FROM tbl_poli WHERE id = ?', [(int) input('poli_id')])) {
                throw new AturanDilanggar('Isi nama dokter dan pilih poliklinik.');
            }
            mysqli_execute_query(db(), 'INSERT INTO tbl_dokter (nama, poli_id) VALUES (?, ?)', [$nama, (int) input('poli_id')]);
            return 'Dokter ditambahkan.';
        case 'jadwal':
            $hari = (int) input('hari');
            $mulai = input('mulai');
            $selesai = input('selesai');
            $kuota = (int) input('kuota');
            $menit = (int) input('menit');
            $jam = '/^([01]\d|2[0-3]):[0-5]\d$/';
            if (!isset(HARI[$hari]) || !preg_match($jam, $mulai) || !preg_match($jam, $selesai) || $mulai >= $selesai
                || $kuota < 1 || $kuota > 500 || $menit < 1 || $menit > 240 || !baris('SELECT 1 AS a FROM tbl_dokter WHERE id = ?', [(int) input('dokter_id')])) {
                throw new AturanDilanggar('Periksa isian jadwal. Jam selesai harus sesudah jam mulai.');
            }
            if (baris('SELECT 1 AS a FROM tbl_jadwal WHERE dokter_id = ? AND hari = ? AND aktif = 1 AND jam_mulai < ? AND jam_selesai > ?',
                [(int) input('dokter_id'), $hari, $selesai, $mulai])) {
                throw new AturanDilanggar('Jadwal bertabrakan dengan jadwal lain milik dokter ini.');
            }
            mysqli_execute_query(db(), 'INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien) VALUES (?, ?, ?, ?, ?, ?)',
                [(int) input('dokter_id'), $hari, $mulai, $selesai, $kuota, $menit]);
            return 'Jadwal ditambahkan.';
        case 'libur':
            $tanggal = input('tanggal');
            $ket = input('keterangan');
            if (!tanggal_valid($tanggal) || $ket === '' || mb_strlen($ket) > 100) {
                throw new AturanDilanggar('Isi tanggal dan keterangan libur.');
            }
            mysqli_execute_query(db(), 'REPLACE INTO tbl_libur (tanggal, keterangan) VALUES (?, ?)', [$tanggal, $ket]);
            $terdampak = (int) baris("SELECT COUNT(*) AS n FROM tbl_pendaftaran WHERE tanggal_layanan = ? AND status = 'menunggu'", [$tanggal])['n'];
            return 'Hari libur disimpan.' . ($terdampak ? " Ada $terdampak pasien yang sudah terdaftar. Hubungi dan batalkan dari halaman Antrian." : '');
        case 'hapus_libur':
            mysqli_execute_query(db(), 'DELETE FROM tbl_libur WHERE tanggal = ?', [input('tanggal')]);
            return 'Hari libur dihapus.';
        case 'tarif':
            $tarif = input('tarif');
            if (!ctype_digit($tarif) || (int) $tarif > 100000000) {
                throw new AturanDilanggar('Tarif berupa angka rupiah tanpa titik.');
            }
            mysqli_execute_query(db(), 'UPDATE tbl_poli SET tarif = ? WHERE id = ?', [(int) $tarif, $id]);
            return 'Tarif konsultasi disimpan.';
        case 'status_poli':
            mysqli_execute_query(db(), 'UPDATE tbl_poli SET aktif = 1 - aktif WHERE id = ?', [$id]);
            return 'Status poliklinik diubah.';
        case 'status_dokter':
            mysqli_execute_query(db(), 'UPDATE tbl_dokter SET aktif = 1 - aktif WHERE id = ?', [$id]);
            return 'Status dokter diubah.';
        case 'status_jadwal':
            mysqli_execute_query(db(), 'UPDATE tbl_jadwal SET aktif = 1 - aktif WHERE id = ?', [$id]);
            return 'Status jadwal diubah.';
    }
    throw new AturanDilanggar('Aksi tidak dikenal.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        flash(simpan_master(input('aksi')));
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
    } catch (mysqli_sql_exception $ex) {
        if ($ex->getCode() !== 1062) {
            throw $ex;
        }
        flash('Nama atau kode sudah dipakai.');
    }
    redirect('jadwal.php');
}

$poli = semua('SELECT * FROM tbl_poli ORDER BY kode');
$dokter = semua('SELECT d.*, p.nama AS poli FROM tbl_dokter d JOIN tbl_poli p ON p.id = d.poli_id ORDER BY p.kode, d.nama');
$jadwal = semua('SELECT j.*, d.nama AS dokter FROM tbl_jadwal j JOIN tbl_dokter d ON d.id = j.dokter_id ORDER BY d.nama, j.hari, j.jam_mulai');
$libur = semua('SELECT * FROM tbl_libur WHERE tanggal >= ? ORDER BY tanggal', [date('Y-m-d')]);

function sakelar(string $aksi, array $b): string
{
    return '<form method="post">' . csrf_field() . '<input type="hidden" name="aksi" value="' . $aksi . '"><input type="hidden" name="id" value="' . (int) $b['id']
        . '"><button type="submit" class="btn btn-kecil btn-garis">' . ($b['aktif'] ? 'Nonaktifkan' : 'Aktifkan') . '</button></form>';
}

halaman_awal('Kelola jadwal', 'master');
?>
<div class="wadah">
    <h1>Kelola jadwal</h1>
    <p class="pengantar">Urutan pengisian: poliklinik, dokter, lalu jadwal praktik.</p>

    <section class="blok">
        <h2>Jadwal praktik</h2>
        <?php if ($dokter): ?>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="jadwal">
            <label>Dokter <select name="dokter_id" required><?php foreach ($dokter as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['nama'] . ' (' . $d['poli'] . ')') ?></option><?php endforeach; ?></select></label>
            <label>Hari <select name="hari" required><?php foreach (HARI as $n => $h): ?><option value="<?= $n ?>"><?= $h ?></option><?php endforeach; ?></select></label>
            <label>Jam mulai <input type="time" name="mulai" required></label>
            <label>Jam selesai <input type="time" name="selesai" required></label>
            <label>Kuota <input type="number" name="kuota" min="1" max="500" required></label>
            <label>Menit per pasien <input type="number" name="menit" min="1" max="240" value="10" required></label>
            <button type="submit" class="btn">Tambah jadwal</button>
        </form>
        <?php else: ?><p class="pengantar">Tambahkan dokter terlebih dahulu.</p><?php endif; ?>
        <?php if ($jadwal): ?>
        <div class="tabel" tabindex="0" role="region" aria-label="Daftar jadwal"><table>
            <thead><tr><th scope="col">Dokter</th><th scope="col">Hari</th><th scope="col">Jam</th><th scope="col">Kuota</th><th scope="col">Menit</th><th scope="col">Tindakan</th></tr></thead>
            <tbody><?php foreach ($jadwal as $j): ?>
                <tr><td><?= e($j['dokter']) ?></td><td><?= HARI[$j['hari']] ?></td><td><?= substr($j['jam_mulai'], 0, 5) ?> sampai <?= substr($j['jam_selesai'], 0, 5) ?></td><td><?= (int) $j['kuota'] ?></td><td><?= (int) $j['menit_per_pasien'] ?></td><td><?= sakelar('status_jadwal', $j) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
    </section>

    <section class="blok">
        <h2>Dokter</h2>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="dokter">
            <label>Nama dokter <input type="text" name="nama" maxlength="100" required></label>
            <label>Poliklinik <select name="poli_id" required><?php foreach ($poli as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['nama']) ?></option><?php endforeach; ?></select></label>
            <button type="submit" class="btn">Tambah dokter</button>
        </form>
        <?php if ($dokter): ?>
        <div class="tabel" tabindex="0" role="region" aria-label="Daftar dokter"><table>
            <thead><tr><th scope="col">Nama</th><th scope="col">Poliklinik</th><th scope="col">Tindakan</th></tr></thead>
            <tbody><?php foreach ($dokter as $d): ?><tr><td><?= e($d['nama']) ?></td><td><?= e($d['poli']) ?></td><td><?= sakelar('status_dokter', $d) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; ?>
    </section>

    <section class="blok">
        <h2>Poliklinik</h2>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="poli">
            <label>Nama <input type="text" name="nama" maxlength="30" required></label>
            <label>Kode antrian <input type="text" name="kode" maxlength="2" required></label>
            <button type="submit" class="btn">Tambah poliklinik</button>
        </form>
        <div class="tabel" tabindex="0" role="region" aria-label="Daftar poliklinik"><table>
            <thead><tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">Tarif konsultasi</th><th scope="col">Tindakan</th></tr></thead>
            <tbody><?php foreach ($poli as $p): ?><tr><td><?= e($p['kode']) ?></td><td><?= e($p['nama']) ?></td><td><form method="post" class="aksi"><?= csrf_field() ?><input type="hidden" name="aksi" value="tarif"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="number" name="tarif" min="0" value="<?= (int) $p['tarif'] ?>" class="input-kecil" aria-label="Tarif <?= e($p['nama']) ?>"><button type="submit" class="btn btn-kecil btn-garis">Simpan</button></form></td><td><?= sakelar('status_poli', $p) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
    </section>

    <section class="blok">
        <h2>Hari libur</h2>
        <form method="post" class="saring"><?= csrf_field() ?><input type="hidden" name="aksi" value="libur">
            <label>Tanggal <input type="date" name="tanggal" min="<?= date('Y-m-d') ?>" required></label>
            <label>Keterangan <input type="text" name="keterangan" maxlength="100" required></label>
            <button type="submit" class="btn">Simpan libur</button>
        </form>
        <?php foreach ($libur as $l): ?>
            <form method="post" class="aksi blok-bawah"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_libur"><input type="hidden" name="tanggal" value="<?= e($l['tanggal']) ?>">
                <span><?= e(format_tanggal($l['tanggal'])) ?>: <?= e($l['keterangan']) ?></span>
                <button type="submit" class="btn btn-kecil btn-garis">Hapus</button></form>
        <?php endforeach; ?>
    </section>
</div>
<?php halaman_akhir(); ?>
