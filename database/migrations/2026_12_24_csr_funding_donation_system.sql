-- Migration: CSR, Funding & Donation Management System (Modules A-F)
-- Date: 2026-12-24
-- Safe migration: Does NOT drop or recreate any existing tables.

USE `bhavika_foundation`;

ALTER TABLE `csr_projects`
  MODIFY COLUMN `focus_area` ENUM('Healthcare','Education','Women Empowerment','Community Development','Community Welfare','Environment','Youth & Relief') NOT NULL,
  ADD COLUMN IF NOT EXISTS `objectives` TEXT DEFAULT NULL AFTER `summary`,
  ADD COLUMN IF NOT EXISTS `funding_requirement` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `budget_amount`,
  ADD COLUMN IF NOT EXISTS `funding_received` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `funding_requirement`,
  ADD COLUMN IF NOT EXISTS `duration_text` VARCHAR(80) DEFAULT NULL AFTER `end_date`,
  ADD COLUMN IF NOT EXISTS `report_file_path` VARCHAR(255) DEFAULT NULL AFTER `cover_image`;

CREATE TABLE IF NOT EXISTS `csr_project_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `report_date` DATE NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `file_mime` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cpr_proj` (`project_id`),
  CONSTRAINT `fk_cpr_proj` FOREIGN KEY (`project_id`) REFERENCES `csr_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cpr_user` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `csr_inquiries`
  ADD COLUMN IF NOT EXISTS `designation` VARCHAR(120) DEFAULT NULL AFTER `contact_person`,
  ADD COLUMN IF NOT EXISTS `company_website` VARCHAR(255) DEFAULT NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `project_id` INT UNSIGNED DEFAULT NULL AFTER `estimated_budget`,
  ADD COLUMN IF NOT EXISTS `internal_notes` TEXT DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `follow_up_date` DATE DEFAULT NULL AFTER `internal_notes`;

CREATE TABLE IF NOT EXISTS `csr_proposals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proposal_code` VARCHAR(40) NOT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `version_label` VARCHAR(20) NOT NULL DEFAULT 'v1.0',
  `budget_details` TEXT DEFAULT NULL,
  `funding_requirement` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `template_content` LONGTEXT DEFAULT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `file_mime` VARCHAR(100) DEFAULT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('active','archived') NOT NULL DEFAULT 'active',
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prop_code` (`proposal_code`),
  KEY `idx_prop_proj` (`project_id`),
  CONSTRAINT `fk_prop_proj` FOREIGN KEY (`project_id`) REFERENCES `csr_projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prop_user` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `csr_proposal_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proposal_id` INT UNSIGNED NOT NULL,
  `version_label` VARCHAR(20) NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_propv_prop` (`proposal_id`),
  CONSTRAINT `fk_propv_prop` FOREIGN KEY (`proposal_id`) REFERENCES `csr_proposals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_propv_user` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fundraising_campaigns` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_code` VARCHAR(40) NOT NULL,
  `project_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `goal_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `raised_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `status` ENUM('active','completed','paused') NOT NULL DEFAULT 'active',
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_camp_code` (`campaign_code`),
  KEY `idx_camp_proj` (`project_id`),
  CONSTRAINT `fk_camp_proj` FOREIGN KEY (`project_id`) REFERENCES `csr_projects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `donations`
  ADD COLUMN IF NOT EXISTS `campaign_id` INT UNSIGNED DEFAULT NULL AFTER `project_id`,
  ADD COLUMN IF NOT EXISTS `transaction_id` VARCHAR(100) DEFAULT NULL AFTER `receipt_no`,
  ADD COLUMN IF NOT EXISTS `purpose` VARCHAR(160) DEFAULT NULL AFTER `amount_paise`,
  ADD COLUMN IF NOT EXISTS `donor_message` TEXT DEFAULT NULL AFTER `purpose`,
  ADD COLUMN IF NOT EXISTS `consent_accepted` TINYINT(1) NOT NULL DEFAULT 1 AFTER `donor_message`,
  ADD COLUMN IF NOT EXISTS `is_80g_eligible` TINYINT(1) NOT NULL DEFAULT 0 AFTER `consent_accepted`;

ALTER TABLE `donations`
  ADD UNIQUE KEY IF NOT EXISTS `uq_donation_txn` (`transaction_id`);

CREATE TABLE IF NOT EXISTS `donation_webhooks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_id` VARCHAR(120) NOT NULL,
  `event_type` VARCHAR(80) NOT NULL,
  `razorpay_order_id` VARCHAR(100) DEFAULT NULL,
  `razorpay_payment_id` VARCHAR(100) DEFAULT NULL,
  `signature_valid` TINYINT(1) NOT NULL DEFAULT 0,
  `payload_json` LONGTEXT NOT NULL,
  `processed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_webhook_event` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
