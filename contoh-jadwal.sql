-- DATA FIKTIF hanya untuk mencoba aplikasi. Jangan diimpor ke sistem sungguhan.
-- Setiap poliklinik mendapat satu dokter contoh yang praktik setiap hari.
USE dbbunda;
INSERT INTO tbl_dokter (nama, poli_id) SELECT CONCAT('Dokter Contoh ', kode), id FROM tbl_poli;
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
SELECT d.id, h.hari, '08:00', '12:00', 20, 10
FROM tbl_dokter d
CROSS JOIN (SELECT 1 AS hari UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7) h
WHERE d.nama LIKE 'Dokter Contoh %';
