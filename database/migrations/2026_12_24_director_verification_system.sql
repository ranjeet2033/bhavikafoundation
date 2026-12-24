-- Migration: Director Management & Document Verification System
-- Date: 2026-12-24
-- Safe migration: Does NOT drop or recreate any existing tables.

USE `bhavika_foundation`;

ALTER TABLE `offer_letters`
  MODIFY COLUMN `status` ENUM('draft','issued','inactive','revoked') NOT NULL DEFAULT 'issued';

ALTER TABLE `appointment_letters`
  MODIFY COLUMN `status` ENUM('draft','issued','inactive','revoked') NOT NULL DEFAULT 'issued';

ALTER TABLE `experience_certificates`
  MODIFY COLUMN `status` ENUM('issued','inactive','revoked') NOT NULL DEFAULT 'issued';

ALTER TABLE `relieving_letters`
  MODIFY COLUMN `status` ENUM('issued','inactive','revoked') NOT NULL DEFAULT 'issued';

ALTER TABLE `id_cards`
  MODIFY COLUMN `status` ENUM('active','inactive','expired','revoked') NOT NULL DEFAULT 'active';

CREATE TABLE IF NOT EXISTS `director_appointments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `director_id` INT UNSIGNED NOT NULL,
  `appointment_no` VARCHAR(60) NOT NULL,
  `designation` VARCHAR(120) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `tenure_end_date` DATE DEFAULT NULL,
  `status` ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dir_appt_no` (`appointment_no`),
  KEY `idx_dir_appt_dir` (`director_id`),
  CONSTRAINT `fk_dir_appt_dir` FOREIGN KEY (`director_id`) REFERENCES `directors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dir_appt_user` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `board_resolutions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resolution_no` VARCHAR(60) NOT NULL,
  `director_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `resolution_date` DATE NOT NULL,
  `summary` TEXT NOT NULL,
  `status` ENUM('active','inactive','revoked') NOT NULL DEFAULT 'active',
  `qr_token` VARCHAR(64) NOT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_res_no` (`resolution_no`),
  UNIQUE KEY `uq_res_qr` (`qr_token`),
  KEY `idx_res_dir` (`director_id`),
  CONSTRAINT `fk_res_dir` FOREIGN KEY (`director_id`) REFERENCES `directors` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `authorized_certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_no` VARCHAR(60) NOT NULL,
  `certificate_type` VARCHAR(100) NOT NULL,
  `recipient_name` VARCHAR(150) NOT NULL,
  `designation_or_role` VARCHAR(120) DEFAULT NULL,
  `issue_date` DATE NOT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `authorized_signatory` VARCHAR(120) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `status` ENUM('active','inactive','revoked') NOT NULL DEFAULT 'active',
  `revoke_reason` VARCHAR(255) DEFAULT NULL,
  `issued_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_authcert_no` (`certificate_no`),
  UNIQUE KEY `uq_authcert_qr` (`qr_token`),
  CONSTRAINT `fk_authcert_user` FOREIGN KEY (`issued_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `verification_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_ref` VARCHAR(80) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `previous_status` VARCHAR(30) DEFAULT NULL,
  `new_status` VARCHAR(30) DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `performed_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vh_entity` (`entity_type`, `entity_ref`),
  CONSTRAINT `fk_vh_user` FOREIGN KEY (`performed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `director_appointments` (`director_id`, `appointment_no`, `designation`, `appointment_date`, `status`, `notes`)
SELECT `id`, CONCAT('BWF/DIR/APPT/2026/', LPAD(`id`, 3, '0')), `designation`, COALESCE(`appointment_date`, '2026-07-30'), 'active', 'Initial Section 8 Incorporation Board Appointment (30 July 2026)'
FROM `directors` WHERE `director_code` IN ('DIR-BWF-001', 'DIR-BWF-002');
