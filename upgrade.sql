-- Untuk database dbbunda dari versi sebelumnya. Impor satu kali.
USE dbbunda;
ALTER TABLE tbl_user ADD COLUMN peran ENUM('pasien','petugas') NOT NULL DEFAULT 'pasien';
ALTER TABLE tbl_pendaftaran ADD COLUMN status ENUM('menunggu','dipanggil','selesai','tidak_hadir','batal') NOT NULL DEFAULT 'menunggu' AFTER nomor_antrian;
