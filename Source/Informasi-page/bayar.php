<?php
require_once __DIR__ . '/../includes/layout.php';
$user = wajib_login();
$id = (int) ambil('id');

// Hanya tagihan milik sendiri.
$p = baris("SELECT * FROM tbl_pendaftaran WHERE id = ? AND user_id = ? AND penjamin = 'umum'", [$id, $user['id']]);
if (!$p || !belum_bayar($id)) {
    flash('Tidak ada tagihan yang perlu dibayar.');
    redirect('informasi.php');
}
$t = tagihan($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    try {
        if (!in_array(input('metode'), ['qris', 'transfer'], true)) {
            throw new AturanDilanggar('Pilih QRIS atau transfer.');
        }
        bayar($id, input('metode'), 0, (int) input('total'), 0);
        flash('Simulasi pembayaran berhasil.');
        redirect('informasi.php?id=' . $id);
    } catch (AturanDilanggar $ex) {
        flash($ex->getMessage());
        redirect('bayar.php?id=' . $id);
    }
}

halaman_awal('Pembayaran online', 'informasi');
?>
<div class="sempit">
    <h1>Pembayaran online</h1>
    <p class="notice peringatan">Simulasi. Tidak ada uang yang berpindah. Jangan mentransfer ke nomor di bawah.</p>
    <form method="post" class="form panel">
        <?= csrf_field() ?><input type="hidden" name="total" value="<?= $t['total'] ?>">
        <dl class="rinci">
            <dt>Konsultasi</dt><dd><?= rupiah($t['biaya_konsultasi']) ?></dd>
            <dt>Tindakan</dt><dd><?= rupiah($t['biaya_tindakan']) ?></dd>
            <dt>Obat</dt><dd><?= rupiah($t['biaya_obat']) ?></dd>
            <dt>Penunjang</dt><dd><?= rupiah($t['biaya_penunjang']) ?></dd>
            <dt>Total</dt><dd><strong><?= rupiah($t['total']) ?></strong></dd>
            <dt>Kode bayar</dt><dd>SIMULASI-<?= sprintf('%08d', $id) ?></dd>
        </dl>
        <label>Metode <select name="metode"><option value="qris">QRIS</option><option value="transfer">Transfer bank</option></select></label>
        <button type="submit" class="btn">Simulasikan pembayaran berhasil</button>
    </form>
</div>
<?php halaman_akhir(); ?>
