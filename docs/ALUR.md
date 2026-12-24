# Alur dan Logika Aplikasi

## Peran

| Peran | Hak akses |
|---|---|
| Pasien | Mendaftar, melihat karcis dan riwayat, membatalkan antrian, mengubah profil |
| Dokter | Memanggil pasiennya sendiri, mencatat pemeriksaan, menulis resep dan rujukan |
| Kasir | Mencatat pembayaran dan mencetak struk |
| Apoteker | Mengelola obat dan stok, menyerahkan obat |
| Perawat | Triase, IGD, catatan rawat inap |
| Lab | Mengisi hasil laboratorium dan radiologi |
| Superadmin | Seluruh hak admin, mengelola akun admin, membuat akun, audit, backup |
| Petugas | Administrasi: mendaftarkan pasien di loket, memproses antrian, mengisi rekam medik, melihat dan mengunduh laporan |
| Admin | Seluruh hak petugas, ditambah mengelola poliklinik, dokter, jadwal, hari libur, dan akun |

## Alur pasien

1. Pasien memilih poliklinik dan tanggal.
2. Sistem menampilkan jadwal dokter beserta sisa kuota.
3. Pasien memilih dokter dan mengisi biodata.
4. Sistem memberikan nomor antrian dan perkiraan jam dilayani.

## Alur pelayanan

1. Petugas atau pasien mendaftar.
2. Dokter memanggil pasien, memeriksa, lalu menyimpan diagnosis, resep, dan rujukan.
3. Kasir mencatat pembayaran. Total = tarif poli + biaya tindakan + harga obat.
4. Apoteker menyerahkan obat setelah lunas. Stok berkurang pada saat itu.

| Dokumen | Dapat dicetak oleh |
|---|---|
| Struk | Pasien pemilik, kasir, admin |
| Resep | Pasien pemilik, dokter pemeriksa, apoteker, admin |
| Rujukan | Pasien pemilik, dokter pemeriksa, petugas, admin |

Pembayaran hanya dicatat (tunai, transfer, atau QRIS yang diverifikasi kasir). Aplikasi tidak memproses uang.

## Aturan pendaftaran

- Tanggal kunjungan berada antara hari ini dan 30 hari ke depan.
- Tanggal tersebut bukan hari libur.
- Jadwal, dokter, dan poliklinik berstatus aktif, dan hari jadwal sesuai tanggal.
- Pendaftaran untuk hari ini ditutup setelah jam praktik berakhir.
- Kuota dihitung per jadwal per tanggal. Antrian yang dibatalkan tidak mengurangi kuota.
- Satu pasien (nama dan tanggal lahir) hanya boleh memiliki satu antrian aktif per poliklinik per hari.
- Nomor antrian berurutan per poliklinik per tanggal dan tidak dipakai ulang.

Perkiraan jam = jam mulai praktik + (jumlah antrian sebelumnya pada jadwal yang sama x menit per pasien).

## Status antrian

| Dari | Ke | Pelaku |
|---|---|---|
| Menunggu | Dipanggil | Petugas |
| Menunggu | Batal | Pasien atau petugas |
| Dipanggil | Selesai | Petugas |
| Dipanggil | Tidak hadir | Petugas |
| Tidak hadir | Menunggu | Petugas |

Pemanggilan dan penyelesaian hanya berlaku pada tanggal kunjungan. Memanggil nomor baru dari halaman petugas otomatis menyelesaikan nomor yang sedang dipanggil pada sesi dokter yang sama. Dokter harus menyimpan pemeriksaan sebelum memanggil berikutnya.

## Keamanan

- Password disimpan sebagai hash.
- Query memakai prepared statement, keluaran di-escape, dan formulir dilindungi token CSRF.
- Login diblokir 15 menit setelah 5 kegagalan untuk email dan alamat IP yang sama.
- Sesi berakhir setelah 1 jam tanpa aktivitas.
- Akun nonaktif tidak dapat masuk.
- Pemberian nomor, pemeriksaan kuota, dan perubahan status dijalankan di bawah kunci database.

## Letak kode

| Berkas | Isi |
|---|---|
| `Source/includes/antrian.php` | Aturan bisnis |
| `Source/includes/layanan.php` | Pemeriksaan, pembayaran, obat, dan hak cetak |
| `Source/includes/app.php` | Sesi, hak akses, dan fungsi bantu |
| `Source/includes/inap.php` | IGD, rawat inap, operasi, dan tagihannya |
| `tests/logika.php` | Uji aturan bisnis (`php tests/logika.php`) |

## Modul rumah sakit

| Modul | Aturan utama |
|---|---|
| Data pasien | Nomor rekam medik dibuat otomatis. Pasien lama dicocokkan dengan nomor dan tanggal lahir |
| IGD | Urutan menurut tingkat triase (merah, kuning, hijau, hitam), lalu waktu datang. Biaya pelayanan IGD tercatat otomatis (contoh Rp100.000, ubah `TARIF_IGD` di `app.php`) |
| Rawat inap | Satu pasien per tempat tidur. Biaya = hari kalender (minimal 1) x tarif + obat, lab, radiologi, tindakan, operasi, biaya IGD, dan biaya lain |
| Operasi | Ruang dan dokter tidak boleh bentrok. Saat selesai, tarifnya masuk tagihan IGD atau rawat inap |
| Farmasi | Stok bertambah lewat penerimaan dan berkurang saat diserahkan |

### Tagihan IGD dan rawat inap

1. Perawat atau dokter memberi obat dan mencatat tindakan. Stok obat berkurang saat obat diberikan.
2. Dokter meminta pemeriksaan lab atau radiologi. Petugas lab mengisi hasilnya.
3. Pasien IGD yang dirawat inap tidak ditagih dua kali. Biaya dan penjaminnya pindah ke tagihan rawat inap. Jika batal dirawat, pilih Pulang atau Dirujuk di halaman IGD.
4. Kasir menerima tagihan setelah pasien meninggalkan IGD atau dipulangkan. Kasir hanya melihat total per kelompok biaya.

Catatan obat, tindakan, dan pemeriksaan yang belum diisi hasilnya dapat dibatalkan selama pasien masih dirawat.

## Reset password

Pengguna memilih "Lupa password?". Tautan berlaku 30 menit, sekali pakai, maksimal 3 permintaan per 15 menit. Email tidak dikirim: tautan masuk ke menu Email simulasi milik superadmin. Superadmin harus memastikan identitas pemilik akun sebelum memberikan tautan. Jika superadmin sendiri lupa password, jalankan `php tools/lihat-email.php email@contoh.com`. Sebelum dipakai untuk data asli, ganti dengan pengiriman email sungguhan.

## Simulasi layanan pihak ketiga

| Layanan | Perilaku |
|---|---|
| BPJS dan asuransi | Nomor diperiksa formatnya. Nomor berakhiran 0 dianggap tidak aktif. SEP berawalan SIM |
| Pembayaran online | Tombol simulasi mencatat lunas. Tidak ada uang yang berpindah |
| WhatsApp | Pesan tampil di halaman Notifikasi |
| Email | Tautan reset tampil di menu Email simulasi |

## Belum ada

Integrasi SATUSEHAT, kepegawaian, akuntansi lengkap, pelacakan stok per batch, HTTPS (diatur di server), dan pengiriman email sungguhan. Rincian biaya IGD dan rawat inap belum punya dokumen cetak per pasien (kasir dapat mencetak halaman tagihan).

Daftar ICD-10 hanya sebagian kecil kode umum. Verifikasi terhadap daftar resmi sebelum dipakai.
