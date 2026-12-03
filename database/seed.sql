-- =============================================================================
-- SIMLAB — seed.sql
-- Data awal: 1 admin, ruangan, aset contoh, pengguna contoh
-- =============================================================================

USE `simlab`;

-- ─────────────────────────────────────────────────────────────────────────────
-- Pengguna (password: password — hash bcrypt)
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `users` (`username`, `password`, `name`, `email`, `role`, `is_active`) VALUES
('admin',      '$2y$12$bhLgfUoDdO2hE1sPSG1j7OjlJs98tj4CrXbCGYeCWqsI/XGH93f2O', 'Administrator SIMLAB', 'admin@simlab.local',    'admin',     1),
('laboran1',   '$2y$12$bhLgfUoDdO2hE1sPSG1j7OjlJs98tj4CrXbCGYeCWqsI/XGH93f2O', 'Budi Santoso',         'laboran1@simlab.local', 'laboran',   1),
('dosen1',     '$2y$12$bhLgfUoDdO2hE1sPSG1j7OjlJs98tj4CrXbCGYeCWqsI/XGH93f2O', 'Dr. Siti Rahayu',      'dosen1@simlab.local',   'dosen',     1),
('kepala_lab', '$2y$12$bhLgfUoDdO2hE1sPSG1j7OjlJs98tj4CrXbCGYeCWqsI/XGH93f2O', 'Prof. Ahmad Wijaya',   'kalab@simlab.local',    'kepala_lab',1);
-- Password untuk semua akun di atas: password

-- ─────────────────────────────────────────────────────────────────────────────
-- Ruangan
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `rooms` (`code`, `name`, `capacity`, `location`, `description`) VALUES
('LAB-01', 'Laboratorium Komputer 1', 30, 'Gedung A Lantai 2', 'Lab utama praktikum pemrograman'),
('LAB-02', 'Laboratorium Komputer 2', 25, 'Gedung A Lantai 2', 'Lab jaringan dan sistem operasi'),
('LAB-03', 'Laboratorium Multimedia',  20, 'Gedung B Lantai 1', 'Lab desain dan multimedia'),
('SERVER',  'Ruang Server',             0, 'Gedung A Lantai 1', 'Ruang server dan infrastruktur jaringan');

-- ─────────────────────────────────────────────────────────────────────────────
-- Aset (Inventaris)
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `assets` (`code`, `name`, `category`, `brand`, `model`, `serial_number`, `processor`, `ram`, `storage`, `os`, `room_id`, `desk_number`, `purchase_date`, `warranty_end`, `condition`, `status`, `layout_x`, `layout_y`) VALUES
('INV-001', 'PC Praktikum 01', 'pc', 'Lenovo', 'ThinkCentre M720', 'SN001ABC', 'Intel Core i5-9400', '8 GB DDR4', 'SSD 256 GB', 'Windows 11 Pro', 1, 'K01', '2022-01-15', '2025-01-15', 'baik',       'aktif', 1, 1),
('INV-002', 'PC Praktikum 02', 'pc', 'Lenovo', 'ThinkCentre M720', 'SN002ABC', 'Intel Core i5-9400', '8 GB DDR4', 'SSD 256 GB', 'Windows 11 Pro', 1, 'K02', '2022-01-15', '2025-01-15', 'baik',       'aktif', 2, 1),
('INV-003', 'PC Praktikum 03', 'pc', 'Lenovo', 'ThinkCentre M720', 'SN003ABC', 'Intel Core i5-9400', '8 GB DDR4', 'SSD 256 GB', 'Windows 11 Pro', 1, 'K03', '2022-01-15', '2025-01-15', 'rusak',      'aktif', 3, 1),
('INV-004', 'PC Praktikum 04', 'pc', 'HP',     'EliteDesk 800',    'SN004HP',  'Intel Core i7-10700','16 GB DDR4','SSD 512 GB', 'Windows 11 Pro', 1, 'K04', '2021-08-20', '2024-08-20', 'diperbaiki', 'aktif', 4, 1),
('INV-005', 'PC Jaringan 01',  'pc', 'Dell',   'OptiPlex 3080',    'SN005DL',  'Intel Core i5-10500','8 GB DDR4', 'HDD 500 GB', 'Ubuntu 22.04',   2, 'K01', '2020-06-10', '2023-06-10', 'baik',       'aktif', 1, 1),
('INV-006', 'Monitor LAB01-K01','monitor','Samsung','S24R350','MON001SA',NULL,NULL,NULL,NULL,                      1, 'K01', '2022-01-15', '2026-01-15', 'baik',       'aktif', NULL, NULL),
('INV-007', 'Switch Jaringan',  'jaringan','Cisco','SG110-24','SW001CS',NULL,NULL,NULL,NULL,                      2, NULL,  '2021-03-05', '2026-03-05', 'baik',       'aktif', NULL, NULL),
('INV-008', 'Proyektor LAB-01', 'proyektor','Epson','EB-X51',  'PJ001EP',NULL,NULL,NULL,NULL,                     1, NULL,  '2023-05-10', '2026-05-10', 'baik',       'aktif', NULL, NULL),
('INV-009', 'Laptop Instruktur','laptop','Asus','VivoBook 15','LT001AS','Intel Core i7-1165G7','16 GB','SSD 512 GB','Windows 11 Pro',1,NULL,'2023-01-20','2026-01-20','baik','aktif',NULL,NULL),
('INV-010', 'PC Multimedia 01', 'pc','Apple','Mac Mini M2','MM001AP','Apple M2','16 GB','SSD 512 GB','macOS Ventura',3,'K01','2023-07-01','2026-07-01','baik','aktif',1,1);

-- ─────────────────────────────────────────────────────────────────────────────
-- Sparepart
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `spareparts` (`code`, `name`, `category`, `unit`, `stock`, `min_stock`, `unit_price`) VALUES
('SP-001', 'RAM DDR4 8GB',           'memori',    'pcs', 10, 2, 350000.00),
('SP-002', 'SSD SATA 256GB',          'penyimpanan','pcs',  5, 1, 450000.00),
('SP-003', 'Keyboard USB',            'periferal', 'pcs', 15, 3, 120000.00),
('SP-004', 'Mouse USB',               'periferal', 'pcs', 15, 3,  85000.00),
('SP-005', 'Kabel HDMI 1.8m',         'kabel',     'pcs', 20, 5,  45000.00),
('SP-006', 'Pasta Termal CPU',        'consumable','tube',  8, 2,  25000.00),
('SP-007', 'UTP Cat6 (box 305m)',     'jaringan',  'box',   2, 1, 750000.00),
('SP-008', 'Thermal Pad 100x100mm',   'consumable','pcs',  12, 3,  18000.00);

-- ─────────────────────────────────────────────────────────────────────────────
-- Software
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `softwares` (`name`, `version`, `license_type`, `license_expiry`, `vendor`) VALUES
('Microsoft Office',  '2021',    'proprietary', '2025-12-31', 'Microsoft'),
('Visual Studio Code', '1.85.0', 'open_source', NULL,         'Microsoft'),
('Python',            '3.12',    'open_source', NULL,         'Python Software Foundation'),
('NetBeans IDE',      '19',      'open_source', NULL,         'Apache'),
('Cisco Packet Tracer','8.2',    'educational', '2025-08-01', 'Cisco'),
('Adobe Photoshop',   '2024',    'proprietary', '2024-12-31', 'Adobe'),
('MySQL Workbench',   '8.0',     'open_source', NULL,         'Oracle'),
('Wireshark',         '4.2',     'open_source', NULL,         'Wireshark Foundation');

-- ─────────────────────────────────────────────────────────────────────────────
-- Mata Kuliah
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `courses` (`code`, `name`, `lecturer`) VALUES
('MK001', 'Pemrograman Web',         'Dr. Siti Rahayu'),
('MK002', 'Jaringan Komputer',       'Ir. Budi Prasetyo, M.T.'),
('MK003', 'Basis Data',              'Dr. Siti Rahayu'),
('MK004', 'Desain Grafis',           'Maya Indah, S.Ds.'),
('MK005', 'Sistem Operasi',          'Ir. Budi Prasetyo, M.T.');

-- ─────────────────────────────────────────────────────────────────────────────
-- Jadwal Pemeliharaan
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `maintenance_schedules` (`room_id`, `title`, `scheduled_at`, `officer_id`, `status`) VALUES
(1, 'Pemeliharaan Rutin LAB-01 Desember', '2026-12-15', 2, 'terjadwal'),
(2, 'Pemeliharaan Rutin LAB-02 Desember', '2026-12-16', 2, 'terjadwal'),
(1, 'Pemeliharaan Rutin LAB-01 November', '2026-11-15', 2, 'terlewat');

-- ─────────────────────────────────────────────────────────────────────────────
-- Log Aktivitas Awal
-- ─────────────────────────────────────────────────────────────────────────────
INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `ip_address`) VALUES
(1, 'system_seed', 'Database diinisialisasi dengan data awal', '127.0.0.1');
