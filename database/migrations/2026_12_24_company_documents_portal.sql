-- Migration: Company Documents Management Portal
-- Date: 2026-12-24
-- Safe migration: Does NOT drop or recreate any existing tables.

USE `bhavika_foundation`;

CREATE TABLE IF NOT EXISTS `document_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `allow_public` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` INT NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doc_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `document_categories` (`name`, `slug`, `allow_public`, `display_order`) VALUES
  ('Certificate of Incorporation', 'certificate-of-incorporation', 1, 1),
  ('MOA', 'moa', 1, 2),
  ('AOA', 'aoa', 1, 3),
  ('Company PAN', 'company-pan', 0, 4),
  ('TAN', 'tan', 0, 5),
  ('12AB Certificate', '12ab-certificate', 1, 6),
  ('80G Certificate', '80g-certificate', 1, 7),
  ('CSR-1 Registration', 'csr-1-registration', 1, 8),
  ('NGO Darpan Certificate', 'ngo-darpan-certificate', 1, 9),
  ('GST Registration, if applicable', 'gst-registration', 1, 10),
  ('Annual Reports', 'annual-reports', 1, 11),
  ('Audit Reports', 'audit-reports', 1, 12),
  ('Financial Statements', 'financial-statements', 1, 13),
  ('CSR Proposals', 'csr-proposals', 1, 14);

ALTER TABLE `company_documents`
  ADD COLUMN IF NOT EXISTS `doc_uid` VARCHAR(40) DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `category_id` INT UNSIGNED DEFAULT NULL AFTER `doc_uid`,
  ADD COLUMN IF NOT EXISTS `expiry_date` DATE DEFAULT NULL AFTER `issue_date`,
  ADD COLUMN IF NOT EXISTS `status` ENUM('active','inactive','expired') NOT NULL DEFAULT 'active' AFTER `expiry_date`,
  ADD COLUMN IF NOT EXISTS `is_approved` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`,
  ADD COLUMN IF NOT EXISTS `original_filename` VARCHAR(255) DEFAULT NULL AFTER `file_path`,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

ALTER TABLE `company_documents`
  ADD UNIQUE KEY IF NOT EXISTS `uq_doc_uid` (`doc_uid`),
  ADD KEY IF NOT EXISTS `idx_doc_cat_status` (`category_id`, `status`),
  ADD KEY IF NOT EXISTS `idx_doc_status_vis` (`status`, `visibility`, `is_approved`);

CREATE TABLE IF NOT EXISTS `document_upload_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `document_id` INT UNSIGNED NOT NULL,
  `action` ENUM('created','edited','file_replaced','status_changed','deleted') NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `file_mime` VARCHAR(100) DEFAULT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `checksum_sha256` CHAR(64) DEFAULT NULL,
  `notes` VARCHAR(500) DEFAULT NULL,
  `performed_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_hist_doc` (`document_id`),
  KEY `idx_doc_hist_user` (`performed_by`),
  CONSTRAINT `fk_doc_hist_doc` FOREIGN KEY (`document_id`) REFERENCES `company_documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_doc_hist_user` FOREIGN KEY (`performed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
