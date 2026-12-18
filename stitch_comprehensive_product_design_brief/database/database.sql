-- =============================================================================
-- Database Schema & Seed Data: Sistem Pendataan Anggota IPR-Y Yogyakarta
-- Target: MySQL 5.7+ / MariaDB 10.4+ (XAMPP)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `ipry_riau`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ipry_riau`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `verification_logs`;
DROP TABLE IF EXISTS `export_logs`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `universities`;
DROP TABLE IF EXISTS `komisariat`;
DROP TABLE IF EXISTS `system_settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabel Komisariat (12 Kabupaten/Kota Asal di Provinsi Riau)
-- -----------------------------------------------------------------------------
CREATE TABLE `komisariat` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` CHAR(3) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `short_name` VARCHAR(60) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_komisariat_code` (`code`),
  UNIQUE KEY `uq_komisariat_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabel Perguruan Tinggi di DIY
-- -----------------------------------------------------------------------------
CREATE TABLE `universities` (
  `id` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `short_name` VARCHAR(50) NOT NULL,
  `type` ENUM('Negeri', 'Swasta') NOT NULL DEFAULT 'Swasta',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_universities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabel Admin / Pengurus Verifikator
-- -----------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('sekum', 'verifikator') NOT NULL DEFAULT 'verifikator',
  `title` VARCHAR(60) NOT NULL DEFAULT 'Verifikator',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Tabel Anggota / Pendaftar (Members)
-- -----------------------------------------------------------------------------
CREATE TABLE `members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nia` VARCHAR(32) NULL DEFAULT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `nik_nim` VARCHAR(32) NOT NULL,
  `komisariat_id` TINYINT UNSIGNED NOT NULL,
  `university_id` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `university_name` VARCHAR(150) NOT NULL,
  `degree` ENUM('D3', 'D4', 'S1', 'S2', 'S3') NOT NULL DEFAULT 'S1',
  `study_program` VARCHAR(120) NOT NULL DEFAULT '-',
  `cohort_year` SMALLINT UNSIGNED NOT NULL,
  `whatsapp` VARCHAR(25) NOT NULL,
  `telegram_username` VARCHAR(64) NULL DEFAULT NULL,
  `domicile_address` TEXT NOT NULL,
  `document_path` VARCHAR(255) NOT NULL,
  `document_original_name` VARCHAR(180) NOT NULL,
  `document_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `document_mime` VARCHAR(80) NOT NULL DEFAULT 'image/jpeg',
  `status` ENUM('PENDING', 'VERIFIED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  `rejection_reason` VARCHAR(255) NULL DEFAULT NULL,
  `verified_by` INT UNSIGNED NULL DEFAULT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  `locked_by` INT UNSIGNED NULL DEFAULT NULL,
  `locked_at` DATETIME NULL DEFAULT NULL,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_members_nia` (`nia`),
  UNIQUE KEY `uq_members_nik_nim` (`nik_nim`),
  KEY `idx_members_status` (`status`),
  KEY `idx_members_komisariat` (`komisariat_id`),
  KEY `idx_members_university` (`university_id`),
  KEY `idx_members_cohort` (`cohort_year`),
  KEY `idx_members_submitted` (`submitted_at`),
  CONSTRAINT `fk_members_komisariat` FOREIGN KEY (`komisariat_id`) REFERENCES `komisariat` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_members_university` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_members_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `admins` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_members_locked_by` FOREIGN KEY (`locked_by`) REFERENCES `admins` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabel Riwayat Verifikasi (Audit Timeline)
-- -----------------------------------------------------------------------------
CREATE TABLE `verification_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` INT UNSIGNED NOT NULL,
  `admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vlog_member` (`member_id`),
  CONSTRAINT `fk_vlog_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_vlog_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Tabel Riwayat Ekspor Database
-- -----------------------------------------------------------------------------
CREATE TABLE `export_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `export_type` ENUM('csv_download', 'telegram_push') NOT NULL,
  `record_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `filename` VARCHAR(150) NOT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_export_admin` (`admin_id`),
  CONSTRAINT `fk_export_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Tabel Pengaturan Sistem (Bot Telegram & Konfigurasi)
-- -----------------------------------------------------------------------------
CREATE TABLE `system_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA
-- =============================================================================

-- 12 Komisariat Kabupaten/Kota di Provinsi Riau
INSERT INTO `komisariat` (`id`, `code`, `name`, `short_name`) VALUES
(1,  'PKU', 'Kota Pekanbaru',            'Pekanbaru'),
(2,  'KPR', 'Kabupaten Kampar',          'Kampar'),
(3,  'BKS', 'Kabupaten Bengkalis',       'Bengkalis'),
(4,  'INH', 'Kabupaten Indragiri Hilir', 'Indragiri Hilir'),
(5,  'SAK', 'Kabupaten Siak',            'Siak'),
(6,  'ROH', 'Kabupaten Rokan Hulu',      'Rokan Hulu'),
(7,  'PLW', 'Kabupaten Pelalawan',       'Pelalawan'),
(8,  'DMI', 'Kota Dumai',                'Kota Dumai'),
(9,  'KTS', 'Kabupaten Kuantan Singingi','Kuantan Singingi'),
(10, 'RHL', 'Kabupaten Rokan Hilir',     'Rokan Hilir'),
(11, 'INU', 'Kabupaten Indragiri Hulu',  'Indragiri Hulu'),
(12, 'MRT', 'Kabupaten Kepulauan Meranti','Kep. Meranti');

-- Perguruan Tinggi di Daerah Istimewa Yogyakarta (18 Kampus)
INSERT INTO `universities` (`id`, `name`, `short_name`, `type`, `is_featured`) VALUES
(1,  'Universitas Gadjah Mada',                      'UGM',         'Negeri', 1),
(2,  'Universitas Negeri Yogyakarta',                'UNY',         'Negeri', 1),
(3,  'UIN Sunan Kalijaga Yogyakarta',                'UIN Suka',    'Negeri', 1),
(4,  'Universitas Muhammadiyah Yogyakarta',          'UMY',         'Swasta', 1),
(5,  'Universitas Islam Indonesia',                  'UII',         'Swasta', 1),
(6,  'UPN "Veteran" Yogyakarta',                     'UPN Veteran', 'Negeri', 1),
(7,  'Universitas Ahmad Dahlan',                     'UAD',         'Swasta', 1),
(8,  'Universitas Sanata Dharma',                    'USD',         'Swasta', 1),
(9,  'Universitas Atma Jaya Yogyakarta',             'UAJY',        'Swasta', 1),
(10, 'Institut Seni Indonesia Yogyakarta',           'ISI Jogja',   'Negeri', 1),
(11, 'Universitas Teknologi Digital Indonesia',      'UTDI',        'Swasta', 1),
(12, 'STIE YKPN Yogyakarta',                         'STIE YKPN',   'Swasta', 1),
(13, 'Universitas Kristen Duta Wacana',              'UKDW',        'Swasta', 1),
(14, 'Universitas Mercu Buana Yogyakarta',           'UMBY',        'Swasta', 1),
(15, 'Poltekkes Kemenkes Yogyakarta',                'Poltekkes',   'Negeri', 1),
(16, 'Politeknik ATK Yogyakarta',                    'Poltek ATK',  'Negeri', 1),
(17, 'Institut Teknologi Nasional Yogyakarta',       'ITNY',        'Swasta', 1),
(18, 'Universitas Jenderal Achmad Yani Yogyakarta',  'UNJAYA',      'Swasta', 1);

-- Admin Demo Accounts (password default untuk keduanya: admin123)
INSERT INTO `admins` (`id`, `full_name`, `email`, `username`, `password_hash`, `role`, `title`, `is_active`) VALUES
(1, 'Siti Aminah',  'sekum@ipry.or.id',       'sekum',       '$2y$10$4Av.XOVxpTsUvFvhBwJ4LeVI2jaEGulWU0E2554FJVUJeGEKEx3g2', 'sekum',       'Sekum',       1),
(2, 'Budi Santoso', 'verifikator@ipry.or.id', 'verifikator', '$2y$10$4Av.XOVxpTsUvFvhBwJ4LeVI2jaEGulWU0E2554FJVUJeGEKEx3g2', 'verifikator', 'Verifikator', 1);

-- Pengaturan Sistem Awal
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('telegram_bot_username', 'ipry_pendataan_bot'),
('telegram_bot_token', ''),
('telegram_admin_chat_id', ''),
('sla_hours', '24');

-- Data Anggota Terverifikasi (VERIFIED) di Seluruh 12 Komisariat & Berbagai Kampus DIY
INSERT INTO `members` (
  `id`, `nia`, `full_name`, `nik_nim`, `komisariat_id`, `university_id`, `university_name`,
  `degree`, `study_program`, `cohort_year`, `whatsapp`, `telegram_username`, `domicile_address`,
  `document_path`, `document_original_name`, `document_size`, `document_mime`,
  `status`, `rejection_reason`, `verified_by`, `verified_at`, `submitted_at`
) VALUES
(1, 'IPRY-KPR-2025-0042', 'Raka Pratama', '1401041205080001', 2, 1, 'Universitas Gadjah Mada',
 'S1', 'Teknik Informatika', 2025, '081268112340', '@raka_pratama',
 'Jl. Pogung Baru Blok D-12, Sinduadi, Mlati, Sleman, DIY',
 'sample_ktm_raka.svg', 'KTM_Raka_UGM.svg', 142000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-06 05:10:00', '2026-12-06 04:15:00'),

(2, 'IPRY-PKU-2025-0091', 'Zahra Amelia', '1471086103060002', 1, 2, 'Universitas Negeri Yogyakarta',
 'S1', 'Pendidikan Bahasa Inggris', 2025, '081371224455', '@zahra_amelia',
 'Jl. Karangmalang Blok C-4, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Zahra_UNY.svg', 138000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-05 14:20:00', '2026-12-05 11:05:00'),

(3, 'IPRY-BKS-2024-0019', 'M. Rizky Fadillah', '1403091508050004', 3, 5, 'Universitas Islam Indonesia',
 'S1', 'Hukum', 2024, '082174009911', '@rizky_fadillah',
 'Jl. Kaliurang KM 13, Ngaglik, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Rizky_UII.svg', 151000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-04 19:30:00', '2026-12-04 16:40:00'),

(4, 'IPRY-INH-2025-0033', 'Putri Rahmawati', '1404044909060007', 4, 4, 'Universitas Muhammadiyah Yogyakarta',
 'S1', 'Ilmu Pemerintahan', 2025, '085271882210', '@putri_rahma',
 'Jl. Brawijaya Tamantirto, Kasihan, Bantul, DIY',
 'sample_ktm_default.svg', 'KTM_Putri_UMY.svg', 129000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-04 10:15:00', '2026-12-03 21:00:00'),

(5, 'IPRY-SAK-2024-0028', 'Dimas Pratama', '1408011211050003', 5, 6, 'UPN "Veteran" Yogyakarta',
 'S1', 'Teknik Perminyakan', 2024, '081275998833', '@dimas_siak',
 'Jl. Babarsari No. 22, Caturtunggal, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Dimas_UPN.svg', 147000, 'image/svg+xml',
 'VERIFIED', NULL, 2, '2026-12-03 16:00:00', '2026-12-03 13:20:00'),

(6, 'IPRY-ROH-2025-0014', 'Siti Nurhaliza', '1406035402070001', 6, 3, 'UIN Sunan Kalijaga Yogyakarta',
 'S1', 'Ekonomi Syariah', 2025, '082284115522', '@siti_nurh',
 'Jl. Timoho Sapen GK I, Gondokusuman, Yogyakarta',
 'sample_ktm_default.svg', 'KTM_Siti_UINSuka.svg', 131000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-02 11:45:00', '2026-12-02 09:10:00'),

(7, 'IPRY-PKU-2024-0088', 'Fajar Nugroho', '1471020704050009', 1, 1, 'Universitas Gadjah Mada',
 'S1', 'Teknik Sipil', 2024, '081266778801', '@fajarnugroho',
 'Jl. Sendowo Blok F-9, Sinduadi, Mlati, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Fajar_UGM.svg', 140000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-12-01 15:10:00', '2026-12-01 12:00:00'),

(8, 'IPRY-PLW-2025-0012', 'Hendra Wijaya', '1405021807060005', 7, 7, 'Universitas Ahmad Dahlan',
 'S1', 'Farmasi', 2025, '085364112299', '@hendra_plw',
 'Jl. Kapas No. 8, Semaki, Umbulharjo, Yogyakarta',
 'sample_ktm_default.svg', 'KTM_Hendra_UAD.svg', 122000, 'image/svg+xml',
 'VERIFIED', NULL, 2, '2026-11-30 14:00:00', '2026-11-30 10:30:00'),

(9, 'IPRY-DMI-2024-0015', 'Tari Anggraini', '1472015901050006', 8, 8, 'Universitas Sanata Dharma',
 'S1', 'Psikologi', 2024, '081365447788', '@tari_dumai',
 'Jl. Affandi Gejayan Gang Guru, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Tari_USD.svg', 135000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-29 17:20:00', '2026-11-29 13:15:00'),

(10, 'IPRY-KTS-2025-0009', 'Arif Rahman Hakim', '1409022103060002', 9, 9, 'Universitas Atma Jaya Yogyakarta',
 'S1', 'Arsitektur', 2025, '082170001122', '@arif_kuansing',
 'Jl. Seturan Raya No. 41, Caturtunggal, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Arif_UAJY.svg', 144000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-28 09:40:00', '2026-11-28 07:15:00'),

(11, 'IPRY-RHL-2024-0011', 'Nabila Syafitri', '1407054506050008', 10, 10, 'Institut Seni Indonesia Yogyakarta',
 'S1', 'Desain Komunikasi Visual', 2024, '081261114477', '@nabila_rohil',
 'Jl. Parangtritis KM 6, Sewon, Bantul, DIY',
 'sample_ktm_default.svg', 'KTM_Nabila_ISI.svg', 155000, 'image/svg+xml',
 'VERIFIED', NULL, 2, '2026-11-27 18:10:00', '2026-11-27 14:45:00'),

(12, 'IPRY-INU-2025-0007', 'Dwiki Saputra', '1402011109060003', 11, 11, 'Universitas Teknologi Digital Indonesia',
 'S1', 'Informatika', 2025, '085265441100', '@dwiki_inhu',
 'Jl. Raya Janti No. 19, Banguntapan, Bantul, DIY',
 'sample_ktm_default.svg', 'KTM_Dwiki_UTDI.svg', 118000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-26 11:30:00', '2026-11-26 08:20:00'),

(13, 'IPRY-MRT-2025-0004', 'Syahroni', '1410010505060001', 12, 12, 'STIE YKPN Yogyakarta',
 'S1', 'Akuntansi', 2025, '082388990011', '@syahroni_mrt',
 'Jl. Seturan Utara No. 7, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Syahroni_YKPN.svg', 126000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-25 13:15:00', '2026-11-25 09:50:00'),

(14, 'IPRY-PKU-2023-0054', 'Melati Kusuma', '1471096212040004', 1, 1, 'Universitas Gadjah Mada',
 'S2', 'Magister Manajemen', 2023, '081175003344', '@melati_ugm',
 'Jl. Teknika Utara No. 3, Pogung, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Melati_UGM.svg', 134000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-24 16:00:00', '2026-11-24 11:30:00'),

(15, 'IPRY-KPR-2024-0031', 'Reza Alamsyah', '1401062802050002', 2, 2, 'Universitas Negeri Yogyakarta',
 'S1', 'Pendidikan Jasmani', 2024, '081270338877', '@reza_kpr',
 'Jl. Colombo Samirono No. 5, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Reza_UNY.svg', 130000, 'image/svg+xml',
 'VERIFIED', NULL, 2, '2026-11-23 10:25:00', '2026-11-23 08:10:00'),

(16, 'IPRY-PKU-2025-0092', 'Kevin Mahardika', '1471041403070005', 1, 3, 'UIN Sunan Kalijaga Yogyakarta',
 'S1', 'Ilmu Komunikasi', 2025, '081378901234', '@kevin_mhd',
 'Jl. Laksda Adisucipto Gang Mawar, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Kevin_UIN.svg', 128000, 'image/svg+xml',
 'VERIFIED', NULL, 1, '2026-11-22 14:40:00', '2026-11-22 10:05:00'),

-- Antrean Menunggu Verifikasi (PENDING)
(17, NULL, 'Nadia Putri Lestari', '1471085204070003', 1, 2, 'Universitas Negeri Yogyakarta',
 'S1', 'Psikologi', 2025, '081275438890', '@nadiaputri_l',
 'Jl. Colombo No. 14, Depok, Sleman, DIY',
 'sample_ktm_nadia.svg', 'KTM_Nadia_UNY.svg', 1468006, 'image/svg+xml',
 'PENDING', NULL, NULL, NULL, '2026-12-07 05:50:00'),

(18, NULL, 'Muhammad Ilham', '1401021908060008', 2, 1, 'Universitas Gadjah Mada',
 'S1', 'Teknik Mesin', 2025, '082169004412', '@m_ilham_kpr',
 'Jl. Kesehatan Sekip Blok B-7, Mlati, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Ilham_UGM.svg', 980420, 'image/svg+xml',
 'PENDING', NULL, NULL, NULL, '2026-12-07 05:26:00'),

(19, NULL, 'Aisyah Ramadhani', '1403016405070002', 3, 3, 'UIN Sunan Kalijaga Yogyakarta',
 'S1', 'Pendidikan Agama Islam', 2025, '085274553310', '@aisyah_bks',
 'Jl. Demangan Baru No. 9, Caturtunggal, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Aisyah_UINSuka.svg', 1120300, 'image/svg+xml',
 'PENDING', NULL, NULL, NULL, '2026-12-07 04:05:00'),

(20, NULL, 'Farhan Maulana', '1408041111060006', 5, 6, 'UPN "Veteran" Yogyakarta',
 'S1', 'Teknik Informatika', 2025, '081268775509', '@farhan_siak',
 'Jl. Tambakbayan No. 33, Depok, Sleman, DIY',
 'sample_ktm_default.svg', 'KTM_Farhan_UPN.svg', 890120, 'image/svg+xml',
 'PENDING', NULL, NULL, NULL, '2026-12-07 01:08:00'),

-- Contoh Pendaftar Ditolak (REJECTED) untuk pengujian alur daftar ulang
(21, NULL, 'Bayu Kurniawan', '1404091201060009', 4, 4, 'Universitas Muhammadiyah Yogyakarta',
 'D3', 'Teknologi Elektro-Medis', 2024, '082288119900', '@bayu_inhil',
 'Jl. Ringroad Selatan, Kasihan, Bantul, DIY',
 'sample_ktm_default.svg', 'KTM_Bayu_UMY.svg', 640000, 'image/svg+xml',
 'REJECTED', 'Foto KTM buram dan NIM tidak terbaca jelas. Silakan unggah ulang foto yang terang.', 1, '2026-12-06 16:40:00', '2026-12-06 10:15:00');

-- Riwayat Verifikasi (Timeline)
INSERT INTO `verification_logs` (`member_id`, `admin_id`, `action`, `description`, `created_at`) VALUES
(1, NULL, 'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-06 04:15:00'),
(1, 1,    'VERIFIED',  'Disetujui & NIA Diterbitkan (Siti Aminah)', '2026-12-06 05:10:00'),
(2, NULL, 'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-05 11:05:00'),
(2, 1,    'VERIFIED',  'Disetujui & NIA Diterbitkan (Siti Aminah)', '2026-12-05 14:20:00'),
(17, NULL,'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-07 05:50:00'),
(18, NULL,'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-07 05:26:00'),
(19, NULL,'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-07 04:05:00'),
(20, NULL,'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-07 01:08:00'),
(21, NULL,'SUBMITTED', 'Berkas Pendaftaran Dikirim (PENDING)', '2026-12-06 10:15:00'),
(21, 1,   'REJECTED',  'Ditolak oleh Siti Aminah: Foto KTM buram dan NIM tidak terbaca jelas.', '2026-12-06 16:40:00');
