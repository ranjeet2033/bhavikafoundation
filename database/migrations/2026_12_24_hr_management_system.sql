-- Migration: Complete HR Management System (Modules 1-7)
-- Date: 2026-12-24
-- Safe migration: Does NOT drop or recreate existing tables.

USE `bhavika_foundation`;

ALTER TABLE `employees`
  ADD COLUMN IF NOT EXISTS `emergency_contact_name` VARCHAR(120) DEFAULT NULL AFTER `address`,
  ADD COLUMN IF NOT EXISTS `emergency_contact_phone` VARCHAR(30) DEFAULT NULL AFTER `emergency_contact_name`,
  ADD COLUMN IF NOT EXISTS `relieving_date` DATE DEFAULT NULL AFTER `joining_date`,
  ADD COLUMN IF NOT EXISTS `deactivated_at` DATETIME DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `deactivated_reason` VARCHAR(255) DEFAULT NULL AFTER `deactivated_at`,
  ADD COLUMN IF NOT EXISTS `updated_by` INT UNSIGNED DEFAULT NULL AFTER `deactivated_reason`;

ALTER TABLE `employees`
  MODIFY COLUMN `status` ENUM('active','on_leave','inactive','terminated') NOT NULL DEFAULT 'active';

ALTER TABLE `offer_letters`
  ADD COLUMN IF NOT EXISTS `revoke_reason` VARCHAR(255) DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `revoked_by` INT UNSIGNED DEFAULT NULL AFTER `revoke_reason`,
  ADD COLUMN IF NOT EXISTS `revoked_at` DATETIME DEFAULT NULL AFTER `revoked_by`;

ALTER TABLE `appointment_letters`
  ADD COLUMN IF NOT EXISTS `revoke_reason` VARCHAR(255) DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `revoked_by` INT UNSIGNED DEFAULT NULL AFTER `revoke_reason`,
  ADD COLUMN IF NOT EXISTS `revoked_at` DATETIME DEFAULT NULL AFTER `revoked_by`;

ALTER TABLE `id_cards`
  ADD COLUMN IF NOT EXISTS `revoke_reason` VARCHAR(255) DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `revoked_by` INT UNSIGNED DEFAULT NULL AFTER `revoke_reason`,
  ADD COLUMN IF NOT EXISTS `revoked_at` DATETIME DEFAULT NULL AFTER `revoked_by`;

CREATE TABLE IF NOT EXISTS `employee_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `doc_type` VARCHAR(80) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `file_mime` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_emp_att_emp` (`employee_id`),
  CONSTRAINT `fk_emp_att_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_emp_att_user` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `event_type` VARCHAR(60) NOT NULL,
  `summary` VARCHAR(255) NOT NULL,
  `details_json` TEXT DEFAULT NULL,
  `performed_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_emp_hist_emp` (`employee_id`),
  CONSTRAINT `fk_emp_hist_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_emp_hist_user` FOREIGN KEY (`performed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `experience_certificates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `certificate_no` VARCHAR(60) NOT NULL,
  `designation` VARCHAR(120) NOT NULL,
  `department_name` VARCHAR(120) DEFAULT NULL,
  `joining_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `authorized_signatory` VARCHAR(120) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `status` ENUM('issued','revoked') NOT NULL DEFAULT 'issued',
  `revoke_reason` VARCHAR(255) DEFAULT NULL,
  `revoked_by` INT UNSIGNED DEFAULT NULL,
  `revoked_at` DATETIME DEFAULT NULL,
  `issued_by` INT UNSIGNED DEFAULT NULL,
  `issued_at` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_exp_cert_no` (`certificate_no`),
  UNIQUE KEY `uq_exp_qr_token` (`qr_token`),
  KEY `idx_exp_emp` (`employee_id`),
  CONSTRAINT `fk_exp_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exp_issuer` FOREIGN KEY (`issued_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `relieving_letters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `letter_no` VARCHAR(60) NOT NULL,
  `designation` VARCHAR(120) NOT NULL,
  `department_name` VARCHAR(120) DEFAULT NULL,
  `joining_date` DATE NOT NULL,
  `last_working_date` DATE NOT NULL,
  `authorized_signatory` VARCHAR(120) NOT NULL,
  `remarks` TEXT DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `status` ENUM('issued','revoked') NOT NULL DEFAULT 'issued',
  `revoke_reason` VARCHAR(255) DEFAULT NULL,
  `revoked_by` INT UNSIGNED DEFAULT NULL,
  `revoked_at` DATETIME DEFAULT NULL,
  `issued_by` INT UNSIGNED DEFAULT NULL,
  `issued_at` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rel_letter_no` (`letter_no`),
  UNIQUE KEY `uq_rel_qr_token` (`qr_token`),
  KEY `idx_rel_emp` (`employee_id`),
  CONSTRAINT `fk_rel_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rel_issuer` FOREIGN KEY (`issued_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `salary_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `pay_month` CHAR(7) NOT NULL,
  `basic_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `hra` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `allowances` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `deductions` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `net_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  `payment_date` DATE DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sal_emp_month` (`employee_id`, `pay_month`),
  KEY `idx_sal_month` (`pay_month`),
  CONSTRAINT `fk_sal_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sal_user` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `salary_revisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `previous_ctc` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `new_ctc` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `effective_date` DATE NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_salrev_emp` (`employee_id`),
  CONSTRAINT `fk_salrev_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_salrev_user` FOREIGN KEY (`approved_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
