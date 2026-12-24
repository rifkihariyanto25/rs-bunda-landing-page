-- DATA CONTOH (FIKTIF) untuk mencoba aplikasi: dua dokter per poliklinik.
-- Nama dan jadwal BUKAN milik dokter RSU Bunda. Jangan dipakai untuk melayani pasien.
-- Aman diimpor lebih dari sekali. Ganti lewat menu Admin > Kelola jadwal.
USE dbbunda;

-- Menonaktifkan data contoh versi lama.
UPDATE tbl_dokter SET aktif = 0 WHERE nama LIKE 'Dokter Contoh %';

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Ayu, Sp.M', id FROM tbl_poli WHERE kode = 'A' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Ayu, Sp.M');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Ayu, Sp.M' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Bima, Sp.M', id FROM tbl_poli WHERE kode = 'A' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Bima, Sp.M');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Bima, Sp.M' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Citra, Sp.PD', id FROM tbl_poli WHERE kode = 'B' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Citra, Sp.PD');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Citra, Sp.PD' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Dimas, Sp.PD', id FROM tbl_poli WHERE kode = 'B' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Dimas, Sp.PD');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Dimas, Sp.PD' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Eka, Sp.THT-KL', id FROM tbl_poli WHERE kode = 'C' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Eka, Sp.THT-KL');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Eka, Sp.THT-KL' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Fajar, Sp.THT-KL', id FROM tbl_poli WHERE kode = 'C' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Fajar, Sp.THT-KL');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Fajar, Sp.THT-KL' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Gita, Sp.JP', id FROM tbl_poli WHERE kode = 'D' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Gita, Sp.JP');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Gita, Sp.JP' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Hadi, Sp.JP', id FROM tbl_poli WHERE kode = 'D' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Hadi, Sp.JP');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Hadi, Sp.JP' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Intan, Sp.OG', id FROM tbl_poli WHERE kode = 'E' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Intan, Sp.OG');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Intan, Sp.OG' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Joko, Sp.OG', id FROM tbl_poli WHERE kode = 'E' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Joko, Sp.OG');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Joko, Sp.OG' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Kirana, Sp.A', id FROM tbl_poli WHERE kode = 'F' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Kirana, Sp.A');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Kirana, Sp.A' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Lukman, Sp.A', id FROM tbl_poli WHERE kode = 'F' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Lukman, Sp.A');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Lukman, Sp.A' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Maya, Sp.B', id FROM tbl_poli WHERE kode = 'G' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Maya, Sp.B');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Maya, Sp.B' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Nanda, Sp.B', id FROM tbl_poli WHERE kode = 'G' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Nanda, Sp.B');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Nanda, Sp.B' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Putri, Sp.P', id FROM tbl_poli WHERE kode = 'H' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Putri, Sp.P');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '08:00', '12:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 1 AS hari UNION SELECT 3 UNION SELECT 5) h
  WHERE d.nama = 'dr. Contoh Putri, Sp.P' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

INSERT INTO tbl_dokter (nama, poli_id) SELECT 'dr. Contoh Raka, Sp.P', id FROM tbl_poli WHERE kode = 'H' AND NOT EXISTS (SELECT 1 FROM tbl_dokter WHERE nama = 'dr. Contoh Raka, Sp.P');
INSERT INTO tbl_jadwal (dokter_id, hari, jam_mulai, jam_selesai, kuota, menit_per_pasien)
  SELECT d.id, h.hari, '13:00', '17:00', 20, 12 FROM tbl_dokter d
  CROSS JOIN (SELECT 2 AS hari UNION SELECT 4 UNION SELECT 6) h
  WHERE d.nama = 'dr. Contoh Raka, Sp.P' AND NOT EXISTS (SELECT 1 FROM tbl_jadwal j WHERE j.dokter_id = d.id);

-- Tarif dan obat contoh (FIKTIF).
UPDATE tbl_poli SET tarif = 100000 WHERE tarif = 0;
INSERT IGNORE INTO tbl_obat (nama, satuan, harga, stok) VALUES
  ('Obat Contoh A', 'tablet', 1000, 500), ('Obat Contoh B', 'kapsul', 2500, 300), ('Obat Contoh C', 'botol', 15000, 50);

UPDATE tbl_penunjang_jenis SET tarif = 75000 WHERE tarif = 0;

INSERT IGNORE INTO tbl_kamar (nama, kelas, tarif) VALUES
  ('Contoh Melati 1', 'Kelas 1', 300000), ('Contoh Melati 2', 'Kelas 2', 200000), ('Contoh Mawar 1', 'Kelas 3', 125000), ('Contoh VIP 1', 'VIP', 600000);
