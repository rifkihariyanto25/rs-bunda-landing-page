-- Memperbarui database dbbunda dari versi sebelumnya (MariaDB, termasuk XAMPP).
-- Aman diimpor lebih dari sekali.
USE dbbunda;
ALTER TABLE tbl_user
  ADD COLUMN IF NOT EXISTS peran ENUM('pasien','petugas','dokter','kasir','apoteker','perawat','lab','admin','superadmin') NOT NULL DEFAULT 'pasien',
  ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE tbl_user MODIFY peran ENUM('pasien','petugas','dokter','kasir','apoteker','perawat','lab','admin','superadmin') NOT NULL DEFAULT 'pasien';
ALTER TABLE tbl_pendaftaran
  ADD COLUMN IF NOT EXISTS status ENUM('menunggu','dipanggil','selesai','tidak_hadir','batal') NOT NULL DEFAULT 'menunggu' AFTER nomor_antrian,
  ADD COLUMN IF NOT EXISTS jadwal_id INT NULL,
  ADD COLUMN IF NOT EXISTS dokter VARCHAR(100) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS tbl_poli (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(30) NOT NULL UNIQUE,
  kode VARCHAR(2) NOT NULL UNIQUE,
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS tbl_dokter (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  poli_id INT NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (poli_id) REFERENCES tbl_poli(id)
);

-- hari: 1 = Senin sampai 7 = Minggu
CREATE TABLE IF NOT EXISTS tbl_jadwal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dokter_id INT NOT NULL,
  hari TINYINT NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  kuota SMALLINT UNSIGNED NOT NULL,
  menit_per_pasien SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (dokter_id) REFERENCES tbl_dokter(id)
);

CREATE TABLE IF NOT EXISTS tbl_libur (
  tanggal DATE PRIMARY KEY,
  keterangan VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS tbl_percobaan_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kunci CHAR(64) NOT NULL,
  waktu INT UNSIGNED NOT NULL,
  INDEX (kunci, waktu)
);

INSERT IGNORE INTO tbl_poli (nama, kode) VALUES
  ('Poli Mata','A'), ('Poli Dalam','B'), ('Poli THT','C'), ('Poli Jantung','D'),
  ('Poli Kandungan','E'), ('Poli Anak','F'), ('Poli Bedah','G'), ('Poli Paru','H');
ALTER TABLE tbl_poli ADD COLUMN IF NOT EXISTS tarif INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE tbl_dokter ADD COLUMN IF NOT EXISTS user_id INT NULL UNIQUE;

CREATE TABLE IF NOT EXISTS tbl_obat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  satuan VARCHAR(20) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS tbl_pemeriksaan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id INT NOT NULL UNIQUE,
  dokter_user_id INT NOT NULL,
  keluhan TEXT NOT NULL,
  diagnosis TEXT NOT NULL,
  tindakan TEXT NOT NULL,
  biaya_tindakan INT UNSIGNED NOT NULL DEFAULT 0,
  rujukan_tujuan VARCHAR(150) NOT NULL DEFAULT '',
  rujukan_alasan VARCHAR(500) NOT NULL DEFAULT '',
  dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  obat_diserahkan DATETIME NULL
);

CREATE TABLE IF NOT EXISTS tbl_resep (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pemeriksaan_id INT NOT NULL,
  obat_id INT NOT NULL,
  nama_obat VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  jumlah SMALLINT UNSIGNED NOT NULL,
  aturan_pakai VARCHAR(100) NOT NULL,
  INDEX (pemeriksaan_id)
);

CREATE TABLE IF NOT EXISTS tbl_pembayaran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id INT NOT NULL UNIQUE,
  biaya_konsultasi INT UNSIGNED NOT NULL,
  biaya_tindakan INT UNSIGNED NOT NULL,
  biaya_obat INT UNSIGNED NOT NULL,
  total INT UNSIGNED NOT NULL,
  metode ENUM('tunai','transfer','qris') NOT NULL,
  diterima INT UNSIGNED NOT NULL,
  kasir_id INT NOT NULL,
  dibayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE tbl_pendaftaran ADD COLUMN IF NOT EXISTS pasien_id INT NULL;

-- Tahap 1: audit, data induk pasien, dan triase.
CREATE TABLE IF NOT EXISTS tbl_audit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  user_id INT NULL,
  nama VARCHAR(100) NOT NULL,
  aksi VARCHAR(50) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT ''
);
CREATE TABLE IF NOT EXISTS tbl_pasien (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_rm VARCHAR(20) NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  tanggal_lahir DATE NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  alamat VARCHAR(255) NOT NULL DEFAULT '',
  alergi VARCHAR(255) NOT NULL DEFAULT '',
  dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (nama, tanggal_lahir)
);
CREATE TABLE IF NOT EXISTS tbl_triase (
  pendaftaran_id INT PRIMARY KEY,
  sistolik SMALLINT UNSIGNED NOT NULL,
  diastolik SMALLINT UNSIGNED NOT NULL,
  nadi SMALLINT UNSIGNED NOT NULL,
  suhu DECIMAL(4,1) NOT NULL,
  napas SMALLINT UNSIGNED NOT NULL,
  saturasi SMALLINT UNSIGNED NOT NULL,
  berat DECIMAL(5,1) NOT NULL,
  tinggi DECIMAL(5,1) NOT NULL,
  keluhan VARCHAR(500) NOT NULL,
  perawat_id INT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Membentuk data induk pasien dari pendaftaran lama.
INSERT INTO tbl_pasien (nama, tanggal_lahir, telepon, alamat)
  SELECT x.nama, x.tanggal_lahir, x.telepon, MAX(x.alamat) FROM tbl_pendaftaran x
  WHERE x.pasien_id IS NULL AND NOT EXISTS (SELECT 1 FROM tbl_pasien p WHERE p.nama = x.nama AND p.tanggal_lahir = x.tanggal_lahir AND p.telepon = x.telepon)
  GROUP BY x.nama, x.tanggal_lahir, x.telepon;
UPDATE tbl_pasien SET no_rm = CONCAT('RM', LPAD(id, 6, '0')) WHERE no_rm IS NULL;
UPDATE tbl_pendaftaran x JOIN tbl_pasien p ON p.nama = x.nama AND p.tanggal_lahir = x.tanggal_lahir AND p.telepon = x.telepon
  SET x.pasien_id = p.id, x.rekam_medik = p.no_rm WHERE x.pasien_id IS NULL;

-- Tahap 2: ICD-10, laboratorium, dan radiologi.
CREATE TABLE IF NOT EXISTS tbl_icd (
  kode VARCHAR(8) PRIMARY KEY,
  nama VARCHAR(150) NOT NULL
);
INSERT IGNORE INTO tbl_icd (kode, nama) VALUES
  ('A09','Diare dan gastroenteritis'), ('E11','Diabetes melitus tipe 2'), ('H10','Konjungtivitis'), ('H25','Katarak senilis'),
  ('H52','Gangguan refraksi dan akomodasi'), ('H66','Otitis media supuratif'), ('I10','Hipertensi esensial'), ('I25','Penyakit jantung iskemik kronik'),
  ('J00','Nasofaringitis akut'), ('J06.9','Infeksi saluran napas atas akut'), ('J18','Pneumonia'), ('J45','Asma'),
  ('K30','Dispepsia fungsional'), ('K35','Apendisitis akut'), ('R50','Demam, penyebab belum diketahui'), ('Z00','Pemeriksaan umum'), ('Z34','Pengawasan kehamilan normal');
CREATE TABLE IF NOT EXISTS tbl_penunjang_jenis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori ENUM('Laboratorium','Radiologi') NOT NULL,
  nama VARCHAR(100) NOT NULL UNIQUE,
  tarif INT UNSIGNED NOT NULL DEFAULT 0
);
INSERT IGNORE INTO tbl_penunjang_jenis (kategori, nama) VALUES
  ('Laboratorium','Darah lengkap'), ('Laboratorium','Gula darah'), ('Laboratorium','Urinalisis'),
  ('Radiologi','Rontgen dada'), ('Radiologi','USG abdomen');
CREATE TABLE IF NOT EXISTS tbl_penunjang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id INT NOT NULL,
  jenis_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  tarif INT UNSIGNED NOT NULL,
  hasil TEXT NULL,
  petugas_id INT NULL,
  selesai DATETIME NULL,
  INDEX (pendaftaran_id)
);
ALTER TABLE tbl_pemeriksaan ADD COLUMN IF NOT EXISTS icd_kode VARCHAR(8) NOT NULL DEFAULT '';
ALTER TABLE tbl_pembayaran ADD COLUMN IF NOT EXISTS biaya_penunjang INT UNSIGNED NOT NULL DEFAULT 0;

-- Tahap 3: IGD, rawat inap, dan operasi.
CREATE TABLE IF NOT EXISTS tbl_igd (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pasien_id INT NOT NULL,
  level TINYINT NOT NULL,
  keluhan VARCHAR(500) NOT NULL,
  status ENUM('observasi','pulang','rawat_inap','dirujuk') NOT NULL DEFAULT 'observasi',
  masuk DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  keluar DATETIME NULL
);
CREATE TABLE IF NOT EXISTS tbl_kamar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE,
  kelas VARCHAR(20) NOT NULL,
  tarif INT UNSIGNED NOT NULL
);
CREATE TABLE IF NOT EXISTS tbl_rawat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pasien_id INT NOT NULL,
  kamar_id INT NOT NULL,
  dokter_id INT NOT NULL,
  diagnosis VARCHAR(500) NOT NULL,
  masuk DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  keluar DATETIME NULL,
  ringkasan TEXT NULL,
  hari SMALLINT UNSIGNED NULL,
  biaya_lain INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NULL,
  metode VARCHAR(10) NULL,
  dibayar DATETIME NULL
);
CREATE TABLE IF NOT EXISTS tbl_catatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  rawat_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  isi TEXT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (rawat_id)
);
CREATE TABLE IF NOT EXISTS tbl_operasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pasien_id INT NOT NULL,
  dokter_id INT NOT NULL,
  ruang VARCHAR(30) NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  tindakan VARCHAR(200) NOT NULL,
  status ENUM('dijadwalkan','selesai','batal') NOT NULL DEFAULT 'dijadwalkan'
);

-- Tahap 4: notifikasi dan penerimaan obat.
CREATE TABLE IF NOT EXISTS tbl_notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  INDEX (user_id, dibaca)
);
CREATE TABLE IF NOT EXISTS tbl_obat_masuk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  obat_id INT NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  harga_beli INT UNSIGNED NOT NULL,
  kedaluwarsa DATE NOT NULL,
  pemasok VARCHAR(100) NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE tbl_pendaftaran
  ADD COLUMN IF NOT EXISTS penjamin ENUM('umum','bpjs','asuransi') NOT NULL DEFAULT 'umum',
  ADD COLUMN IF NOT EXISTS nomor_penjamin VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS sep VARCHAR(30) NOT NULL DEFAULT '';
ALTER TABLE tbl_pembayaran MODIFY metode ENUM('tunai','transfer','qris','penjamin') NOT NULL;

-- Tahap 5: biaya IGD dan rawat inap, penjamin, serta reset password.
CREATE TABLE IF NOT EXISTS tbl_biaya (
  id INT AUTO_INCREMENT PRIMARY KEY,
  igd_id INT NULL,
  rawat_id INT NULL,
  kategori ENUM('layanan','tindakan','obat','penunjang','operasi') NOT NULL,
  nama VARCHAR(200) NOT NULL,
  jumlah SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  tarif INT UNSIGNED NOT NULL,
  obat_id INT NULL,
  hasil TEXT NULL,
  selesai DATETIME NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (igd_id), INDEX (rawat_id)
);
CREATE TABLE IF NOT EXISTS tbl_reset (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  kedaluwarsa DATETIME NOT NULL,
  dipakai TINYINT(1) NOT NULL DEFAULT 0,
  dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS tbl_email (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tujuan VARCHAR(150) NOT NULL,
  subjek VARCHAR(150) NOT NULL,
  tautan VARCHAR(255) NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE tbl_igd
  ADD COLUMN IF NOT EXISTS penjamin ENUM('umum','bpjs','asuransi') NOT NULL DEFAULT 'umum',
  ADD COLUMN IF NOT EXISTS nomor_penjamin VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS sep VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS total INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS metode VARCHAR(10) NULL,
  ADD COLUMN IF NOT EXISTS dibayar DATETIME NULL;
ALTER TABLE tbl_rawat
  ADD COLUMN IF NOT EXISTS penjamin ENUM('umum','bpjs','asuransi') NOT NULL DEFAULT 'umum',
  ADD COLUMN IF NOT EXISTS nomor_penjamin VARCHAR(30) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS sep VARCHAR(30) NOT NULL DEFAULT '';
ALTER TABLE tbl_operasi ADD COLUMN IF NOT EXISTS tarif INT UNSIGNED NOT NULL DEFAULT 0;
