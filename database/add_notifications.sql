-- ================================================================
-- add_notifications.sql
-- ================================================================
-- Project  : Student Assignment Submission System
-- College  : Government Degree College Totakan
-- Team     : M. Ilyas, Ibadullah, Haroon Rashid
-- Step     : 13 — Notification System
-- ================================================================
--
-- HOW TO RUN:
--   1. Open phpMyAdmin → select database student_assignment_system
--   2. Click "SQL" tab, paste this file, click "Go"
--   OR: mysql -u root student_assignment_system < add_notifications.sql
--
-- This script is SAFE to re-run (uses IF NOT EXISTS).
-- ================================================================

USE `student_assignment_system`;

-- ────────────────────────────────────────────────────────────────
-- TABLE: notifications
-- Stores in-app notifications for students, teachers, and admins.
-- ────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED   NOT NULL COMMENT 'FK → users.id (recipient)',
    `title`      VARCHAR(160)   NOT NULL COMMENT 'Short notification headline',
    `message`    TEXT           NOT NULL COMMENT 'Full notification body',
    `type`       ENUM(
                     'assignment_new',
                     'assignment_due',
                     'submission_received',
                     'grade_released',
                     'system',
                     'info'
                 ) NOT NULL DEFAULT 'info'
                 COMMENT 'Category used to pick icon/colour',
    `related_id` INT UNSIGNED   DEFAULT NULL COMMENT 'Optional FK to related row (assignment/submission id)',
    `link`       VARCHAR(255)   DEFAULT NULL COMMENT 'Optional URL to navigate to on click',
    `is_read`    TINYINT(1)     NOT NULL DEFAULT 0 COMMENT '0=unread, 1=read',
    `created_at` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_notif_user_id`   (`user_id`),
    KEY `idx_notif_is_read`   (`user_id`, `is_read`),
    KEY `idx_notif_created`   (`created_at`),

    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='In-app notifications for all user roles';
