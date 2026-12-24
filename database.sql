CREATE DATABASE IF NOT EXISTS dbbunda CHARACTER SET utf8mb4;
USE dbbunda;

CREATE TABLE IF NOT EXISTS tbl_user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fullname VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  peran ENUM('pasien','petugas','admin') NOT NULL DEFAULT 'pasien',
  aktif TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS tbl_pendaftaran (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  rekam_medik VARCHAR(20) NOT NULL DEFAULT '',
  tanggal_lahir DATE NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  jenis_pendaftaran VARCHAR(20) NOT NULL,
  poliklinik VARCHAR(30) NOT NULL,
  tanggal_layanan DATE NOT NULL,
  nomor_antrian SMALLINT UNSIGNED NOT NULL,
  jadwal_id INT NULL,
  dokter VARCHAR(100) NOT NULL DEFAULT '',
  status ENUM('menunggu','dipanggil','selesai','tidak_hadir','batal') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY antrian_unik (tanggal_layanan, poliklinik, nomor_antrian),
  FOREIGN KEY (user_id) REFERENCES tbl_user(id) ON DELETE CASCADE
);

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
