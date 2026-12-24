-- Memperbarui database dbbunda dari versi sebelumnya (MariaDB, termasuk XAMPP).
-- Aman diimpor lebih dari sekali.
USE dbbunda;
ALTER TABLE tbl_user
  ADD COLUMN IF NOT EXISTS peran ENUM('pasien','petugas','admin') NOT NULL DEFAULT 'pasien',
  ADD COLUMN IF NOT EXISTS aktif TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE tbl_user MODIFY peran ENUM('pasien','petugas','admin') NOT NULL DEFAULT 'pasien';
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
