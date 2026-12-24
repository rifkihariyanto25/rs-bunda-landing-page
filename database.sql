CREATE DATABASE IF NOT EXISTS dbbunda CHARACTER SET utf8mb4;
USE dbbunda;

CREATE TABLE IF NOT EXISTS tbl_user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fullname VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  peran ENUM('pasien','petugas') NOT NULL DEFAULT 'pasien'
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
  status ENUM('menunggu','dipanggil','selesai','tidak_hadir','batal') NOT NULL DEFAULT 'menunggu',
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY antrian_unik (tanggal_layanan, poliklinik, nomor_antrian),
  FOREIGN KEY (user_id) REFERENCES tbl_user(id) ON DELETE CASCADE
);
