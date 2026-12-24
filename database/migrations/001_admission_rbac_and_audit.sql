-- Migration 001: RBAC user_roles, audit_logs, and cms_content (skil3775_admission)
-- Non-destructive: does NOT alter or drop existing users or student_data tables.

CREATE TABLE IF NOT EXISTS `user_roles` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `role` ENUM('super_admin','admin','counselor','faculty','student','examinee') NOT NULL DEFAULT 'admin',
    `assigned_by` INT(11) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_roles_user` (`user_id`),
    KEY `idx_user_roles_role` (`role`),
    CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NULL,
    `user_role` VARCHAR(32) NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(64) NULL,
    `entity_id` VARCHAR(64) NULL,
    `details` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_action` (`action`),
    KEY `idx_audit_entity` (`entity_type`, `entity_id`),
    KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_content` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(100) NOT NULL,
    `page_slug` VARCHAR(64) NOT NULL DEFAULT 'home',
    `title` VARCHAR(255) NULL,
    `subtitle` VARCHAR(255) NULL,
    `body` MEDIUMTEXT NULL,
    `media_path` VARCHAR(255) NULL,
    `meta_json` JSON NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by` INT(11) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cms_section` (`page_slug`, `section_key`),
    KEY `idx_cms_published` (`is_published`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
