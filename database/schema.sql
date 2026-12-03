-- =============================================================================
-- SIMLAB — Sistem Informasi Manajemen Laboratorium Komputer
-- schema.sql — Skema lengkap semua tabel (Tahap 1-4)
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE DATABASE IF NOT EXISTS `simlab`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `simlab`;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: rate_limits (tidak ada FK)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `rate_limits`;
CREATE TABLE `rate_limits` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action`     VARCHAR(50)     NOT NULL,
  `ip_address` VARCHAR(45)     NOT NULL,
  `created_at` INT UNSIGNED    NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_rl_action_ip` (`action`, `ip_address`),
  INDEX `idx_rl_created`   (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: users
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)     NOT NULL,
  `password`   VARCHAR(255)    NOT NULL,
  `name`       VARCHAR(100)    NOT NULL,
  `email`      VARCHAR(100)    NOT NULL,
  `role`       ENUM('admin','laboran','dosen','kepala_lab','pelapor') NOT NULL DEFAULT 'pelapor',
  `is_active`  TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email`    (`email`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: activity_logs
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    NULL,
  `action`      VARCHAR(100)    NOT NULL,
  `description` TEXT            NULL,
  `ip_address`  VARCHAR(45)     NULL,
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_al_user`    (`user_id`),
  INDEX `idx_al_action`  (`action`),
  INDEX `idx_al_created` (`created_at`),
  -- user bisa dihapus akun; log tetap ada (SET NULL)
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: rooms (ruangan lab)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(20)  NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `capacity`    SMALLINT     NOT NULL DEFAULT 0 COMMENT 'jumlah kursi/komputer',
  `location`    VARCHAR(200) NULL,
  `description` TEXT         NULL,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rooms_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: assets (inventaris perangkat)
-- Tidak ada kolom agen: hostname, ip_address, online_status, last_seen
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `assets`;
CREATE TABLE `assets` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`            VARCHAR(50)  NOT NULL COMMENT 'kode inventaris unik',
  `name`            VARCHAR(150) NOT NULL,
  `category`        ENUM('pc','laptop','monitor','jaringan','proyektor','periferal','lainnya') NOT NULL,
  `brand`           VARCHAR(100) NULL,
  `model`           VARCHAR(100) NULL,
  `serial_number`   VARCHAR(100) NULL,
  `processor`       VARCHAR(150) NULL,
  `ram`             VARCHAR(50)  NULL,
  `storage`         VARCHAR(100) NULL,
  `os`              VARCHAR(100) NULL,
  `room_id`         INT UNSIGNED NULL,
  `desk_number`     VARCHAR(20)  NULL,
  `purchase_date`   DATE         NULL,
  `warranty_end`    DATE         NULL,
  `condition`       ENUM('baik','rusak','diperbaiki','dihapus') NOT NULL DEFAULT 'baik',
  `status`          ENUM('aktif','dipindahkan','dihapus') NOT NULL DEFAULT 'aktif',
  `notes`           TEXT         NULL,
  `layout_x`        SMALLINT     NULL COMMENT 'posisi x pada denah lab',
  `layout_y`        SMALLINT     NULL COMMENT 'posisi y pada denah lab',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assets_code` (`code`),
  INDEX `idx_assets_room`      (`room_id`),
  INDEX `idx_assets_condition` (`condition`),
  INDEX `idx_assets_status`    (`status`),
  INDEX `idx_assets_category`  (`category`),
  INDEX `idx_assets_warranty`  (`warranty_end`),
  -- Jika ruangan dihapus, aset tidak ikut terhapus; room_id menjadi NULL
  CONSTRAINT `fk_assets_room` FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: damage_reports (laporan kerusakan)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `damage_reports`;
CREATE TABLE `damage_reports` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_code`     VARCHAR(20)  NOT NULL COMMENT 'kode tiket unik, tidak mudah ditebak',
  `asset_id`        INT UNSIGNED NOT NULL,
  `reporter_id`     INT UNSIGNED NULL COMMENT 'NULL jika pelapor publik (tidak login)',
  `reporter_name`   VARCHAR(100) NULL COMMENT 'nama pelapor publik',
  `reporter_email`  VARCHAR(100) NULL,
  `category`        ENUM('hardware','software','jaringan','kelistrikan','lainnya') NOT NULL,
  `description`     TEXT         NOT NULL,
  `photo_path`      VARCHAR(255) NULL,
  `priority`        ENUM('rendah','sedang','tinggi','kritis') NOT NULL DEFAULT 'sedang',
  `source`          ENUM('manual','qr_scan') NOT NULL DEFAULT 'manual',
  `status`          ENUM('menunggu','diproses','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
  `handler_id`      INT UNSIGNED NULL COMMENT 'teknisi/laboran yang menangani',
  `handler_notes`   TEXT         NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `resolved_at`     DATETIME     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dr_ticket`    (`ticket_code`),
  INDEX `idx_dr_asset`         (`asset_id`),
  INDEX `idx_dr_reporter`      (`reporter_id`),
  INDEX `idx_dr_status`        (`status`),
  INDEX `idx_dr_priority`      (`priority`),
  INDEX `idx_dr_created`       (`created_at`),
  -- Aset tidak dihapus fisik; hanya status 'dihapus', jadi RESTRICT aman
  CONSTRAINT `fk_dr_asset`    FOREIGN KEY (`asset_id`)   REFERENCES `assets`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dr_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dr_handler`  FOREIGN KEY (`handler_id`)  REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: spareparts
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `spareparts`;
CREATE TABLE `spareparts` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `code`         VARCHAR(50)    NOT NULL,
  `name`         VARCHAR(150)   NOT NULL,
  `category`     VARCHAR(100)   NULL,
  `unit`         VARCHAR(30)    NOT NULL DEFAULT 'pcs',
  `stock`        INT            NOT NULL DEFAULT 0 COMMENT 'stok tidak boleh minus',
  `min_stock`    INT            NOT NULL DEFAULT 0 COMMENT 'batas minimum peringatan',
  `unit_price`   DECIMAL(15,2)  NOT NULL DEFAULT 0.00,
  `notes`        TEXT           NULL,
  `created_at`   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sp_code` (`code`),
  INDEX `idx_sp_stock` (`stock`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: sparepart_transactions (riwayat masuk/keluar/penyesuaian)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `sparepart_transactions`;
CREATE TABLE `sparepart_transactions` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sparepart_id` INT UNSIGNED    NOT NULL,
  `type`         ENUM('masuk','keluar','penyesuaian') NOT NULL,
  `quantity`     INT             NOT NULL,
  `stock_before` INT             NOT NULL,
  `stock_after`  INT             NOT NULL,
  `reference`    VARCHAR(100)    NULL COMMENT 'ID maintenance_log atau nomor dokumen',
  `notes`        TEXT            NULL,
  `user_id`      INT UNSIGNED    NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_spt_sparepart` (`sparepart_id`),
  INDEX `idx_spt_type`      (`type`),
  INDEX `idx_spt_created`   (`created_at`),
  CONSTRAINT `fk_spt_sparepart` FOREIGN KEY (`sparepart_id`) REFERENCES `spareparts`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_spt_user`      FOREIGN KEY (`user_id`)      REFERENCES `users`(`id`)      ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: maintenance_schedules (jadwal pemeliharaan berkala)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `maintenance_schedules`;
CREATE TABLE `maintenance_schedules` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`       INT UNSIGNED NULL,
  `title`         VARCHAR(200) NOT NULL,
  `scheduled_at`  DATE         NOT NULL,
  `officer_id`    INT UNSIGNED NULL COMMENT 'petugas yang ditugaskan',
  `status`        ENUM('terjadwal','selesai','terlewat','dibatalkan') NOT NULL DEFAULT 'terjadwal',
  `notes`         TEXT         NULL,
  `created_by`    INT UNSIGNED NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ms_room`      (`room_id`),
  INDEX `idx_ms_scheduled` (`scheduled_at`),
  INDEX `idx_ms_status`    (`status`),
  CONSTRAINT `fk_ms_room`    FOREIGN KEY (`room_id`)   REFERENCES `rooms`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ms_officer` FOREIGN KEY (`officer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ms_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: maintenance_logs (catatan tindakan)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `maintenance_logs`;
CREATE TABLE `maintenance_logs` (
  `id`               INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `asset_id`         INT UNSIGNED   NOT NULL,
  `schedule_id`      INT UNSIGNED   NULL COMMENT 'terkait jadwal pemeliharaan',
  `damage_report_id` INT UNSIGNED   NULL COMMENT 'terkait tiket kerusakan',
  `type`             ENUM('pemeriksaan_berkala','perbaikan','instalasi_ulang','penggantian_komponen') NOT NULL,
  `description`      TEXT           NOT NULL COMMENT 'tindakan yang dilakukan',
  `technician_id`    INT UNSIGNED   NULL,
  `maintenance_date` DATE           NOT NULL,
  `cost`             DECIMAL(15,2)  NOT NULL DEFAULT 0.00,
  `result`           ENUM('berhasil','perlu_tindak_lanjut','rusak_permanen') NOT NULL DEFAULT 'berhasil',
  `notes`            TEXT           NULL,
  `created_at`       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ml_asset`    (`asset_id`),
  INDEX `idx_ml_date`     (`maintenance_date`),
  INDEX `idx_ml_schedule` (`schedule_id`),
  INDEX `idx_ml_report`   (`damage_report_id`),
  CONSTRAINT `fk_ml_asset`    FOREIGN KEY (`asset_id`)         REFERENCES `assets`(`id`)          ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ml_schedule` FOREIGN KEY (`schedule_id`)      REFERENCES `maintenance_schedules`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ml_report`   FOREIGN KEY (`damage_report_id`) REFERENCES `damage_reports`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ml_tech`     FOREIGN KEY (`technician_id`)    REFERENCES `users`(`id`)            ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: maintenance_spareparts (sparepart yang dipakai di satu catatan)
-- Pemotongan stok dilakukan di PHP dalam transaksi, bukan trigger
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `maintenance_spareparts`;
CREATE TABLE `maintenance_spareparts` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `maintenance_log_id` INT UNSIGNED NOT NULL,
  `sparepart_id`     INT UNSIGNED  NOT NULL,
  `quantity`         INT           NOT NULL DEFAULT 1,
  `unit_price`       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  INDEX `idx_msp_log`       (`maintenance_log_id`),
  INDEX `idx_msp_sparepart` (`sparepart_id`),
  CONSTRAINT `fk_msp_log`  FOREIGN KEY (`maintenance_log_id`) REFERENCES `maintenance_logs`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_msp_sp`   FOREIGN KEY (`sparepart_id`)       REFERENCES `spareparts`(`id`)       ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: softwares (daftar software)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `softwares`;
CREATE TABLE `softwares` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(150) NOT NULL,
  `version`         VARCHAR(50)  NULL,
  `license_type`    ENUM('freeware','open_source','proprietary','educational','trial') NOT NULL DEFAULT 'freeware',
  `license_expiry`  DATE         NULL,
  `vendor`          VARCHAR(100) NULL,
  `notes`           TEXT         NULL,
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_sw_expiry` (`license_expiry`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: asset_software (checklist software per komputer)
-- Tanpa kolom sync_source; unik pada (asset_id, software_id)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `asset_software`;
CREATE TABLE `asset_software` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id`         INT UNSIGNED NOT NULL,
  `software_id`      INT UNSIGNED NOT NULL,
  `install_status`   ENUM('terpasang','belum_terpasang','perlu_update') NOT NULL DEFAULT 'terpasang',
  `installed_version` VARCHAR(50) NULL,
  `install_date`     DATE         NULL,
  `notes`            TEXT         NULL,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_as_asset_sw` (`asset_id`, `software_id`),
  INDEX `idx_as_software` (`software_id`),
  CONSTRAINT `fk_as_asset`  FOREIGN KEY (`asset_id`)    REFERENCES `assets`(`id`)    ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT `fk_as_sw`     FOREIGN KEY (`software_id`) REFERENCES `softwares`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: courses (mata kuliah)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       VARCHAR(20)  NOT NULL,
  `name`       VARCHAR(150) NOT NULL,
  `lecturer`   VARCHAR(100) NULL,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: course_software_requirements (kebutuhan software per mata kuliah)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `course_software_requirements`;
CREATE TABLE `course_software_requirements` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id`   INT UNSIGNED NOT NULL,
  `software_id` INT UNSIGNED NOT NULL,
  `notes`       VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_csr_course_sw` (`course_id`, `software_id`),
  INDEX `idx_csr_software` (`software_id`),
  CONSTRAINT `fk_csr_course` FOREIGN KEY (`course_id`)   REFERENCES `courses`(`id`)    ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT `fk_csr_sw`     FOREIGN KEY (`software_id`) REFERENCES `softwares`(`id`)  ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: lab_schedules (jadwal praktikum + booking)
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `lab_schedules`;
CREATE TABLE `lab_schedules` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`      INT UNSIGNED NOT NULL,
  `course_id`    INT UNSIGNED NULL,
  `title`        VARCHAR(200) NOT NULL,
  `lecturer`     VARCHAR(100) NULL,
  `schedule_date` DATE        NOT NULL,
  `start_time`   TIME         NOT NULL,
  `end_time`     TIME         NOT NULL,
  `type`         ENUM('praktikum','booking') NOT NULL DEFAULT 'praktikum',
  `status`       ENUM('menunggu','disetujui','ditolak','selesai') NOT NULL DEFAULT 'disetujui',
  `rejection_reason` TEXT     NULL,
  `requested_by` INT UNSIGNED NULL,
  `approved_by`  INT UNSIGNED NULL,
  `notes`        TEXT         NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ls_room`   (`room_id`),
  INDEX `idx_ls_date`   (`schedule_date`),
  INDEX `idx_ls_status` (`status`),
  INDEX `idx_ls_course` (`course_id`),
  CONSTRAINT `fk_ls_room`      FOREIGN KEY (`room_id`)      REFERENCES `rooms`(`id`)   ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ls_course`    FOREIGN KEY (`course_id`)    REFERENCES `courses`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ls_requester` FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`)   ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ls_approver`  FOREIGN KEY (`approved_by`)  REFERENCES `users`(`id`)   ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: asset_mutations (riwayat perpindahan aset)
-- Dalam satu transaksi: catat di sini, lalu update assets.room_id
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `asset_mutations`;
CREATE TABLE `asset_mutations` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id`        INT UNSIGNED NOT NULL,
  `from_room_id`    INT UNSIGNED NULL,
  `from_desk`       VARCHAR(20)  NULL,
  `to_room_id`      INT UNSIGNED NULL,
  `to_desk`         VARCHAR(20)  NULL,
  `reason`          TEXT         NOT NULL,
  `mutation_date`   DATE         NOT NULL,
  `requested_by`    INT UNSIGNED NULL,
  `approved_by`     INT UNSIGNED NULL,
  `status`          ENUM('diajukan','disetujui','ditolak') NOT NULL DEFAULT 'disetujui',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_am_asset`      (`asset_id`),
  INDEX `idx_am_from_room`  (`from_room_id`),
  INDEX `idx_am_to_room`    (`to_room_id`),
  INDEX `idx_am_date`       (`mutation_date`),
  CONSTRAINT `fk_am_asset`      FOREIGN KEY (`asset_id`)     REFERENCES `assets`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_am_from_room`  FOREIGN KEY (`from_room_id`) REFERENCES `rooms`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_am_to_room`    FOREIGN KEY (`to_room_id`)   REFERENCES `rooms`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_am_requester`  FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_am_approver`   FOREIGN KEY (`approved_by`)  REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Tabel: asset_disposals (pengajuan penghapusan aset)
-- asset_id TIDAK UNIQUE agar pengajuan yang ditolak bisa diulang
-- ─────────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `asset_disposals`;
CREATE TABLE `asset_disposals` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id`        INT UNSIGNED NOT NULL COMMENT 'tidak UNIQUE: boleh diajukan ulang jika ditolak',
  `ba_number`       VARCHAR(50)  NULL COMMENT 'format: BA/HAPUS/{tahun}/{urut}',
  `reason`          TEXT         NOT NULL,
  `condition_desc`  TEXT         NULL COMMENT 'deskripsi kondisi saat pengajuan',
  `status`          ENUM('diajukan','disetujui','ditolak') NOT NULL DEFAULT 'diajukan',
  `rejection_reason` TEXT        NULL,
  `requested_by`    INT UNSIGNED NULL,
  `approved_by`     INT UNSIGNED NULL,
  `requested_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at`     DATETIME     NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_ad_asset`   (`asset_id`),
  INDEX `idx_ad_status`  (`status`),
  INDEX `idx_ad_ba`      (`ba_number`),
  CONSTRAINT `fk_ad_asset`     FOREIGN KEY (`asset_id`)     REFERENCES `assets`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ad_requester` FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ad_approver`  FOREIGN KEY (`approved_by`)  REFERENCES `users`(`id`)  ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
