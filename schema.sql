-- ================================================
-- Skema database Checklist Komisioning UPT
-- Import file ini lewat phpMyAdmin di cPanel hosting
-- ================================================

CREATE TABLE IF NOT EXISTS checklist_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  section VARCHAR(100) NOT NULL,
  item TEXT NOT NULL,
  include_flag ENUM('Yes','No') NOT NULL DEFAULT 'Yes',
  pic VARCHAR(50) DEFAULT '',
  upload_status ENUM('Uploaded','Not Yet') NOT NULL DEFAULT 'Not Yet',
  status VARCHAR(20) DEFAULT '',
  note TEXT DEFAULT '',
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checklist_meta (
  meta_key VARCHAR(50) PRIMARY KEY,
  meta_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO checklist_meta (meta_key, meta_value) VALUES
('upt', 'UPT Manado'),
('ultg', 'ULTG Sawangan'),
('job', 'Pemeliharaan Bay Line #2 Tomohon GI Teling'),
('date', '19 Januari 2026'),
('substation', 'GI Teling'),
('executor', 'ULTG\nSAWANGAN'),
('supervisor', 'PP :\nFauzy Kuntoro\n\nPK3 :\nReinaldo');

-- Data contoh (boleh dihapus lewat halaman admin kalau tidak perlu)
INSERT INTO checklist_items (section, item, include_flag, pic, upload_status, status, note, sort_order) VALUES
('DOCUMENT', 'Dokumen JSA', 'Yes', 'PK3', 'Uploaded', 'Approved', '', 1),
('DOCUMENT', 'WP', 'Yes', 'PK3', 'Uploaded', 'Approved', '', 2),
('DOCUMENT', 'DP3', 'Yes', 'PK3', 'Uploaded', 'Approved', '', 3),
('DOCUMENT', 'SOP Manuver Pembebasan dan Pemberian Tegangan (dari UP2B)', 'Yes', '', 'Uploaded', 'Approved', '', 4),
('DOCUMENT', 'Checklist hotspot sebelum manuver', 'Yes', '', 'Uploaded', 'Approved', '', 5),
('DOCUMENT', 'Checklist Pemeliharaan', 'Yes', 'PP', 'Uploaded', 'Approved', '', 6),
('DOCUMENT', 'SOP manuver berbasis foto', 'Yes', 'PM', 'Uploaded', 'Approved', '', 7),
('DOCUMENT', 'Formulir QC Safety Advisor', 'Yes', '', 'Uploaded', 'Approved', '', 8),
('DOCUMENT', 'BA Kesesuaian Setting', 'Yes', '', 'Uploaded', 'Approved', '', 9),
('DOCUMENT', 'BA deklarasi kesiapan peralatan', 'Yes', '', 'Uploaded', 'Approved', '', 10),
('PHOTOS', 'Pengecekan Dokumen DP3, JSA, WP', 'Yes', 'PK3', 'Uploaded', 'Approved', '', 1),
('PHOTOS', 'Pantauan hotspot sebelum manuver', 'Yes', '', 'Uploaded', 'Approved', '', 2),
('PHOTOS', 'Manuver menggunakan SOP berbasis foto', 'Yes', 'PM', 'Uploaded', 'Approved', '', 3),
('PHOTOS', 'Pengecekan parameter arus-tegangan setelah pembebasan', 'Yes', 'PM', 'Uploaded', 'Approved', '', 4),
('PHOTOS', 'Merubah switch control di PMT dan PMS menjadi off', 'Yes', '', 'Uploaded', 'Approved', '', 5),
('PHOTOS', 'PMT', 'Yes', '', 'Uploaded', 'Approved', '', 6),
('PHOTOS', 'PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 7),
('PHOTOS', 'PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 8),
('PHOTOS', 'PMS Line', 'No', '', 'Not Yet', '', '', 9),
('PHOTOS', 'Mematikan supply catu daya AC-DC', 'Yes', '', 'Uploaded', 'Approved', '', 10),
('PHOTOS', 'PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 11),
('PHOTOS', 'PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 12),
('PHOTOS', 'PMS Line', 'No', '', 'Not Yet', '', '', 13),
('PHOTOS', 'Pemasangan lock elektrik dan mekanik PMS (internal dan eksternal)', 'Yes', '', 'Uploaded', 'Approved', '', 14),
('PHOTOS', 'PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 15),
('PHOTOS', 'PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 16),
('PHOTOS', 'PMS Line', 'No', '', 'Not Yet', '', '', 17),
('PHOTOS', 'Pengecekan sisa tegangan (Voltage detector)', 'Yes', '', 'Uploaded', 'Approved', '', 18),
('PHOTOS', 'Pemasangan grounding (tertera jumlah terpasang)', 'Yes', '', 'Uploaded', 'Approved', '', 19),
('PHOTOS', 'Pemasangan LOTO', 'Yes', '', 'Uploaded', 'Approved', '', 20),
('PHOTOS', 'Pemasangan Rambu-rambu', 'Yes', '', 'Uploaded', 'Approved', '', 21),
('PHOTOS', 'Status AR', 'No', '', 'Not Yet', '', '', 22),
('PHOTOS', 'Safety briefing sebelum pemeliharaan', 'Yes', 'PP', 'Uploaded', 'Approved', '', 23),
('PHOTOS', 'Kegiatan pemeliharaan (penggunaan checklist)', 'Yes', 'PP', 'Uploaded', 'Approved', '', 24),
('PHOTOS', 'Safety briefing pasca istirahat', 'Yes', '', 'Uploaded', 'Approved', '', 25),
('PHOTOS', 'Pencatatan nilai tegangan induksi (khusus bay line)', 'No', '', 'Not Yet', '', '', 26),
('PHOTOS', 'QC Safety Advisor', 'Yes', '', 'Uploaded', 'Approved', '', 27),
('PROSES PENORMALAN', 'Pelepasan rambu-rambu', 'Yes', 'PK3', 'Uploaded', 'Approved', '', 18),
('PROSES PENORMALAN', 'Pelepasan Loto', 'Yes', '', 'Uploaded', 'Approved', '', 19),
('PROSES PENORMALAN', 'Pelepasan grounding (tertera jumlah terpasang)', 'Yes', '', 'Uploaded', 'Approved', '', 20),
('PROSES PENORMALAN', 'Pelepasan lock elektrik dan mekanik PMS (internal dan eksternal)', 'Yes', '', 'Uploaded', 'Approved', '', 21),
('PROSES PENORMALAN', 'PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 22),
('PROSES PENORMALAN', 'PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 23),
('PROSES PENORMALAN', 'PMS Line', 'No', '', 'Not Yet', '', '', 24),
('PROSES PENORMALAN', 'Menyalakan supply catu daya AC-DC di PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 25),
('PROSES PENORMALAN', 'Menyalakan supply catu daya AC-DC di PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 26),
('PROSES PENORMALAN', 'Menyalakan supply catu daya AC-DC di PMS Line', 'No', '', 'Not Yet', '', '', 27),
('PROSES PENORMALAN', 'Merubah switch control di PMT dan PMS menjadi remote', 'Yes', '', 'Uploaded', 'Approved', '', 28),
('PROSES PENORMALAN', 'PMT', 'Yes', '', 'Uploaded', 'Approved', '', 29),
('PROSES PENORMALAN', 'PMS Bus A', 'Yes', '', 'Uploaded', 'Approved', '', 30),
('PROSES PENORMALAN', 'PMS Bus B', 'Yes', '', 'Uploaded', 'Approved', '', 31),
('PROSES PENORMALAN', 'PMS Line', 'No', '', 'Not Yet', '', '', 32),
('PROSES PENORMALAN', 'Pengecekan parameter arus-tegangan setelah pemberian tegangan', 'Yes', 'PM', 'Uploaded', 'Approved', '', 33);


