-- Migration 004: Unified Auth, RBAC Roles, Password Resets, and Student Portal Activation (skil3775_admission)
-- Non-destructive: preserves all existing users, student_data, and examinee_tbl records.

ALTER TABLE `user_roles`
    MODIFY COLUMN `role` ENUM(
        'super_admin',
        'admin',
        'counsellor',
        'counselor',
        'teacher',
        'faculty',
        'exam_manager',
        'student',
        'examinee'
    ) NOT NULL DEFAULT 'admin';

-- Seed default RBAC roles for existing staff accounts if not already assigned
INSERT IGNORE INTO `user_roles` (`user_id`, `role`)
SELECT
    `id`,
    CASE
        WHEN LOWER(`username`) = 'admin' THEN 'super_admin'
        ELSE 'admin'
    END
FROM `users`;

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `account_type` ENUM('staff','examinee','student') NOT NULL,
    `account_id` INT(11) NOT NULL,
    `identifier` VARCHAR(190) NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_token` (`token_hash`),
    KEY `idx_pr_account` (`account_type`, `account_id`),
    KEY `idx_pr_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_auth` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_data_id` INT(10) NOT NULL,
    `u_card` VARCHAR(12) NOT NULL,
    `password_hash` VARCHAR(255) NULL DEFAULT NULL,
    `examinee_id` INT(11) NULL DEFAULT NULL,
    `activated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_auth_ucard` (`u_card`),
    KEY `idx_student_auth_sd_id` (`student_data_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
