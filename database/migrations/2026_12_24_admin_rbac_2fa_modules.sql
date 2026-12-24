-- Migration: Full Admin Dashboard RBAC, 2FA, Password Resets, Sessions & Appointment Letters
-- Date: 2026-12-24
-- Safe migration: Does NOT drop or recreate existing tables.

USE `bhavika_foundation`;

INSERT INTO `roles` (`slug`, `name`) VALUES
  ('super_admin', 'Super Admin'),
  ('director', 'Director'),
  ('hr_manager', 'HR Manager'),
  ('document_manager', 'Document Manager'),
  ('csr_manager', 'CSR Manager'),
  ('finance_manager', 'Finance Manager')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

ALTER TABLE `admin_users`
  ADD COLUMN IF NOT EXISTS `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `password_hash`,
  ADD COLUMN IF NOT EXISTS `two_factor_secret` VARCHAR(64) DEFAULT NULL AFTER `two_factor_enabled`,
  ADD COLUMN IF NOT EXISTS `session_timeout_minutes` INT UNSIGNED NOT NULL DEFAULT 30 AFTER `status`;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pw_reset_token` (`token_hash`),
  KEY `idx_pw_reset_user` (`user_id`),
  CONSTRAINT `fk_pw_reset_user` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(128) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `last_activity` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_sess_id` (`session_id`),
  KEY `idx_user_sess_user` (`user_id`),
  CONSTRAINT `fk_user_sess_user` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointment_letters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employee_id` INT UNSIGNED NOT NULL,
  `letter_no` VARCHAR(60) NOT NULL,
  `designation` VARCHAR(120) NOT NULL,
  `department_name` VARCHAR(120) DEFAULT NULL,
  `salary_ctc` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `joining_date` DATE NOT NULL,
  `probation_months` TINYINT UNSIGNED NOT NULL DEFAULT 6,
  `work_location` VARCHAR(150) NOT NULL,
  `terms_text` TEXT DEFAULT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `issued_by` INT UNSIGNED DEFAULT NULL,
  `issued_at` DATE NOT NULL,
  `status` ENUM('draft','issued','revoked') NOT NULL DEFAULT 'issued',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appt_letter_no` (`letter_no`),
  UNIQUE KEY `uq_appt_qr_token` (`qr_token`),
  KEY `idx_appt_emp` (`employee_id`),
  CONSTRAINT `fk_appt_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_issuer` FOREIGN KEY (`issued_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
