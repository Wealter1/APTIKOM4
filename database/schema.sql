-- ============================================================================
-- Smart Member Directory APTIKOM - MySQL 8.0+ DDL Schema
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Covers: 12 Core PRD Tables + Excel V2 Alignments + Operational Tables
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `aptikom_directory`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `aptikom_directory`;

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `notification_logs`;
DROP TABLE IF EXISTS `change_request_attachments`;
DROP TABLE IF EXISTS `profile_audit_logs`;
DROP TABLE IF EXISTS `profile_change_requests`;
DROP TABLE IF EXISTS `verifier_scopes`;
DROP TABLE IF EXISTS `activation_tokens`;
DROP TABLE IF EXISTS `member_research_interests`;
DROP TABLE IF EXISTS `member_expertise`;
DROP TABLE IF EXISTS `member_affiliations`;
DROP TABLE IF EXISTS `user_accounts`;
DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `research_interests`;
DROP TABLE IF EXISTS `expertise_areas`;
DROP TABLE IF EXISTS `structural_positions`;
DROP TABLE IF EXISTS `academic_positions`;
DROP TABLE IF EXISTS `study_programs`;
DROP TABLE IF EXISTS `campuses`;
DROP TABLE IF EXISTS `cities`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. roles (Master 09_Role_Pengguna)
-- ----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. cities (Master 01_Wilayah)
-- ----------------------------------------------------------------------------
CREATE TABLE `cities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `province_name` VARCHAR(100) NOT NULL,
  `city_type` ENUM('KABUPATEN', 'KOTA') NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cities_province_type_name` (`province_name`, `city_type`, `name`),
  KEY `idx_cities_active` (`is_active`, `province_name`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. campuses (Core PRD + Master 02_Kampus)
-- ----------------------------------------------------------------------------
CREATE TABLE `campuses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `institution_code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `acronym` VARCHAR(40) NULL,
  `institution_type` VARCHAR(20) NOT NULL DEFAULT 'PTS',
  `city_id` BIGINT UNSIGNED NOT NULL,
  `address` VARCHAR(255) NULL,
  `website` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_campuses_institution_code` (`institution_code`),
  KEY `idx_campuses_city_active` (`city_id`, `is_active`, `name`),
  CONSTRAINT `fk_campuses_city`
    FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. study_programs (Core PRD + Master 03_Prodi)
--    Includes UNIQUE (id, campus_id) for composite FK enforcement
-- ----------------------------------------------------------------------------
CREATE TABLE `study_programs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campus_id` BIGINT UNSIGNED NOT NULL,
  `program_code` VARCHAR(64) NOT NULL,
  `degree_level` VARCHAR(20) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_study_programs_code` (`program_code`),
  UNIQUE KEY `uq_study_programs_id_campus` (`id`, `campus_id`),
  UNIQUE KEY `uq_study_programs_campus_degree_name` (`campus_id`, `degree_level`, `name`),
  KEY `idx_study_programs_campus_active` (`campus_id`, `is_active`, `name`),
  CONSTRAINT `fk_study_programs_campus`
    FOREIGN KEY (`campus_id`) REFERENCES `campuses` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. academic_positions (Core PRD + Master 04_Jabatan_Akademik)
-- ----------------------------------------------------------------------------
CREATE TABLE `academic_positions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_academic_positions_code` (`code`),
  KEY `idx_academic_positions_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. structural_positions (Excel V2 Master 05_Jabatan_Struktural)
-- ----------------------------------------------------------------------------
CREATE TABLE `structural_positions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(60) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_structural_positions_code` (`code`),
  KEY `idx_structural_positions_active` (`is_active`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. expertise_areas (Core PRD + Master 06_Keahlian with self-referencing parent_id)
-- ----------------------------------------------------------------------------
CREATE TABLE `expertise_areas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(64) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `parent_id` BIGINT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_expertise_areas_code` (`code`),
  KEY `idx_expertise_parent_active` (`parent_id`, `is_active`, `name`),
  CONSTRAINT `fk_expertise_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `expertise_areas` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. research_interests (Core PRD + Master 07_Topik_Penelitian & 08_Topik_PkM)
-- ----------------------------------------------------------------------------
CREATE TABLE `research_interests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `interest_type` ENUM('RESEARCH', 'PKM') NOT NULL,
  `code` VARCHAR(64) NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `parent_id` BIGINT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_research_interests_type_code` (`interest_type`, `code`),
  KEY `idx_research_interests_type_parent` (`interest_type`, `parent_id`, `is_active`, `name`),
  CONSTRAINT `fk_research_interests_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `research_interests` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. members (Core PRD - Identity & Privacy Separated from User Account Status)
-- ----------------------------------------------------------------------------
CREATE TABLE `members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_number` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(180) NOT NULL,
  `front_title` VARCHAR(60) NULL,
  `back_title` VARCHAR(60) NULL,
  `nidn_nuptk` VARCHAR(30) NULL,
  `email` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `photo_path` VARCHAR(255) NULL,
  `bio` TEXT NULL,
  `orcid_url` VARCHAR(255) NULL,
  `linkedin_url` VARCHAR(255) NULL,
  `google_scholar_url` VARCHAR(255) NULL,
  `website_url` VARCHAR(255) NULL,
  `profile_visibility` ENUM('PUBLIC', 'MEMBERS_ONLY', 'PRIVATE') NOT NULL DEFAULT 'PUBLIC',
  `email_visibility` ENUM('PUBLIC', 'MEMBERS_ONLY', 'PRIVATE') NOT NULL DEFAULT 'PRIVATE',
  `phone_visibility` ENUM('PUBLIC', 'MEMBERS_ONLY', 'PRIVATE') NOT NULL DEFAULT 'PRIVATE',
  `membership_status` ENUM('PENDING', 'ACTIVE', 'SUSPENDED', 'INACTIVE') NOT NULL DEFAULT 'PENDING',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_members_number` (`member_number`),
  UNIQUE KEY `uq_members_email` (`email`),
  UNIQUE KEY `uq_members_nidn` (`nidn_nuptk`),
  KEY `idx_members_directory` (`membership_status`, `profile_visibility`, `full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. user_accounts (Core PRD - Authentication & Role)
-- ----------------------------------------------------------------------------
CREATE TABLE `user_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NULL,
  `email` VARCHAR(180) NOT NULL,
  `password_hash` VARCHAR(255) NULL,
  `role_code` VARCHAR(40) NOT NULL DEFAULT 'MEMBER',
  `account_status` ENUM('PENDING', 'ACTIVE', 'SUSPENDED', 'LOCKED') NOT NULL DEFAULT 'PENDING',
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_accounts_email` (`email`),
  UNIQUE KEY `uq_user_accounts_member` (`member_id`),
  KEY `idx_user_accounts_role_status` (`role_code`, `account_status`),
  CONSTRAINT `fk_user_accounts_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_user_accounts_role`
    FOREIGN KEY (`role_code`) REFERENCES `roles` (`code`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. member_affiliations (Core PRD)
--     Enforces:
--       - Composite FK (study_program_id, campus_id) -> study_programs(id, campus_id)
--       - Max 1 primary affiliation per member via generated column + unique index
--       - Primary affiliation must be VERIFIED
--       - Date integrity CHECK (valid_until IS NULL OR valid_until >= valid_from)
-- ----------------------------------------------------------------------------
CREATE TABLE `member_affiliations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `campus_id` BIGINT UNSIGNED NOT NULL,
  `study_program_id` BIGINT UNSIGNED NOT NULL,
  `academic_position_id` BIGINT UNSIGNED NOT NULL,
  `structural_position_id` BIGINT UNSIGNED NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `primary_member_guard` BIGINT UNSIGNED
    GENERATED ALWAYS AS (CASE WHEN `is_primary` = 1 THEN `member_id` ELSE NULL END) STORED,
  `verification_status` ENUM('PENDING', 'VERIFIED', 'REJECTED', 'EXPIRED') NOT NULL DEFAULT 'PENDING',
  `valid_from` DATE NOT NULL,
  `valid_until` DATE NULL,
  `evidence_file_path` VARCHAR(255) NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_single_primary_affiliation` (`primary_member_guard`),
  KEY `idx_aff_search` (`verification_status`, `campus_id`, `study_program_id`, `academic_position_id`, `valid_from`, `valid_until`),
  KEY `idx_aff_member_primary` (`member_id`, `is_primary`, `verification_status`),
  KEY `idx_aff_expiry` (`verification_status`, `valid_until`),
  CONSTRAINT `fk_aff_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_aff_program_campus`
    FOREIGN KEY (`study_program_id`, `campus_id`) REFERENCES `study_programs` (`id`, `campus_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_aff_academic_pos`
    FOREIGN KEY (`academic_position_id`) REFERENCES `academic_positions` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_aff_structural_pos`
    FOREIGN KEY (`structural_position_id`) REFERENCES `structural_positions` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_aff_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_aff_dates`
    CHECK (`valid_until` IS NULL OR `valid_until` >= `valid_from`),
  CONSTRAINT `chk_aff_primary_verified`
    CHECK (`is_primary` = 0 OR `verification_status` = 'VERIFIED')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. member_expertise (Core PRD)
-- ----------------------------------------------------------------------------
CREATE TABLE `member_expertise` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `expertise_id` BIGINT UNSIGNED NOT NULL,
  `declaration_status` ENUM('SELF_DECLARED', 'PENDING_VERIFICATION', 'VERIFIED', 'REJECTED') NOT NULL DEFAULT 'SELF_DECLARED',
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_expertise` (`member_id`, `expertise_id`),
  KEY `idx_member_expertise_lookup` (`expertise_id`, `declaration_status`, `member_id`),
  CONSTRAINT `fk_member_expertise_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_member_expertise_area`
    FOREIGN KEY (`expertise_id`) REFERENCES `expertise_areas` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_member_expertise_verifier`
    FOREIGN KEY (`verified_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. member_research_interests (Core PRD)
-- ----------------------------------------------------------------------------
CREATE TABLE `member_research_interests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `research_interest_id` BIGINT UNSIGNED NOT NULL,
  `declaration_status` ENUM('SELF_DECLARED', 'PENDING_VERIFICATION', 'VERIFIED', 'REJECTED') NOT NULL DEFAULT 'SELF_DECLARED',
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_research_interest` (`member_id`, `research_interest_id`),
  KEY `idx_member_interest_lookup` (`research_interest_id`, `declaration_status`, `member_id`),
  CONSTRAINT `fk_member_interest_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_member_interest_topic`
    FOREIGN KEY (`research_interest_id`) REFERENCES `research_interests` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_member_interest_verifier`
    FOREIGN KEY (`verified_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. activation_tokens (Operational - Single-Use Email Activation Tokens)
-- ----------------------------------------------------------------------------
CREATE TABLE `activation_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_account_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_activation_token_hash` (`token_hash`),
  KEY `idx_activation_user_expiry` (`user_account_id`, `expires_at`, `used_at`),
  CONSTRAINT `fk_activation_user`
    FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_activation_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. verifier_scopes (Operational - Regional/Campus Scope for Verifier & Operator)
-- ----------------------------------------------------------------------------
CREATE TABLE `verifier_scopes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_account_id` BIGINT UNSIGNED NOT NULL,
  `scope_type` ENUM('PROVINCE', 'CITY', 'CAMPUS') NOT NULL,
  `province_name` VARCHAR(100) NULL,
  `city_id` BIGINT UNSIGNED NULL,
  `campus_id` BIGINT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_verifier_scopes_user` (`user_account_id`, `is_active`, `scope_type`),
  KEY `idx_verifier_scopes_campus` (`campus_id`, `is_active`),
  KEY `idx_verifier_scopes_city` (`city_id`, `is_active`),
  CONSTRAINT `fk_verifier_scopes_user`
    FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_verifier_scopes_city`
    FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `fk_verifier_scopes_campus`
    FOREIGN KEY (`campus_id`) REFERENCES `campuses` (`id`)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT `chk_verifier_scope_target`
    CHECK (
      (`scope_type` = 'PROVINCE' AND `province_name` IS NOT NULL) OR
      (`scope_type` = 'CITY' AND `city_id` IS NOT NULL) OR
      (`scope_type` = 'CAMPUS' AND `campus_id` IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. profile_change_requests (Core PRD - Staging Pending Sensitive Changes)
-- ----------------------------------------------------------------------------
CREATE TABLE `profile_change_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `submitted_by` BIGINT UNSIGNED NOT NULL,
  `request_type` ENUM(
    'AFFILIATION_CREATE',
    'AFFILIATION_UPDATE',
    'ACADEMIC_POSITION_UPDATE',
    'PROFILE_SENSITIVE_UPDATE',
    'EXPERTISE_UPDATE',
    'INTEREST_UPDATE'
  ) NOT NULL,
  `target_table` VARCHAR(64) NULL,
  `target_record_id` BIGINT UNSIGNED NULL,
  `campus_id` BIGINT UNSIGNED NULL,
  `old_payload` JSON NULL,
  `change_payload` JSON NOT NULL,
  `status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
  `reviewed_by` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `review_note` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pcr_queue` (`status`, `campus_id`, `created_at`),
  KEY `idx_pcr_member_status` (`member_id`, `status`, `created_at`),
  CONSTRAINT `fk_pcr_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pcr_submitted_by`
    FOREIGN KEY (`submitted_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pcr_campus`
    FOREIGN KEY (`campus_id`) REFERENCES `campuses` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_pcr_reviewed_by`
    FOREIGN KEY (`reviewed_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. change_request_attachments (Operational - Private Proof Documents)
-- ----------------------------------------------------------------------------
CREATE TABLE `change_request_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `change_request_id` BIGINT UNSIGNED NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_filename` VARCHAR(255) NOT NULL,
  `storage_path` VARCHAR(500) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `checksum_sha256` CHAR(64) NOT NULL,
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cra_request` (`change_request_id`),
  CONSTRAINT `fk_cra_request`
    FOREIGN KEY (`change_request_id`) REFERENCES `profile_change_requests` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_cra_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. profile_audit_logs (Core PRD - Append-Only Governance Trail)
-- ----------------------------------------------------------------------------
CREATE TABLE `profile_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` BIGINT UNSIGNED NULL,
  `actor_user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(64) NOT NULL,
  `entity_id` BIGINT UNSIGNED NULL,
  `change_request_id` BIGINT UNSIGNED NULL,
  `before_data` JSON NULL,
  `after_data` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_member_time` (`member_id`, `created_at`),
  KEY `idx_audit_actor_time` (`actor_user_id`, `created_at`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  CONSTRAINT `fk_audit_member`
    FOREIGN KEY (`member_id`) REFERENCES `members` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_audit_actor`
    FOREIGN KEY (`actor_user_id`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_audit_change_request`
    FOREIGN KEY (`change_request_id`) REFERENCES `profile_change_requests` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. notification_logs (Operational - Async Notification & Retry Queue)
-- ----------------------------------------------------------------------------
CREATE TABLE `notification_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_account_id` BIGINT UNSIGNED NULL,
  `recipient_email` VARCHAR(180) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `status` ENUM('PENDING', 'SENT', 'FAILED') NOT NULL DEFAULT 'PENDING',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_error` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notif_status` (`status`, `created_at`),
  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
