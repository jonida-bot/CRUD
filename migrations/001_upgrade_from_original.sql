-- Migration: upgrade an existing installation of the original project.
-- Use this INSTEAD of database.sql if you already have data you want to keep.
-- Back up your database before running:  mysqldump -u root -p crud > backup.sql

USE `crud`;

-- ---- users -----------------------------------------------------
ALTER TABLE `users`
  ADD COLUMN `role` ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER `password`,
  ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Make sure usernames cannot repeat.
ALTER TABLE `users` ADD UNIQUE KEY `uniq_users_username` (`username`);

-- Promote the first existing account to administrator.
UPDATE `users` SET `role` = 'admin' ORDER BY `id` ASC LIMIT 1;

-- ---- players ---------------------------------------------------
ALTER TABLE `players`
  ADD COLUMN `email`      VARCHAR(190) DEFAULT NULL AFTER `age`,
  ADD COLUMN `class`      VARCHAR(50)  DEFAULT NULL AFTER `email`,
  ADD COLUMN `status`     ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active' AFTER `class`,
  ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `status`,
  ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Clamp any out-of-range ages so the new constraint can be applied.
UPDATE `players` SET `age` = 5   WHERE `age` < 5;
UPDATE `players` SET `age` = 100 WHERE `age` > 100;

ALTER TABLE `players`
  MODIFY `age` TINYINT UNSIGNED NOT NULL,
  ADD CONSTRAINT `chk_players_age` CHECK (`age` BETWEEN 5 AND 100);

ALTER TABLE `players`
  ADD UNIQUE KEY `uniq_players_email`   (`email`),
  ADD KEY        `idx_players_lastname` (`lastname`),
  ADD KEY        `idx_players_firstname`(`firstname`),
  ADD KEY        `idx_players_class`    (`class`),
  ADD KEY        `idx_players_status`   (`status`),
  ADD KEY        `idx_players_created_at` (`created_at`);

-- ---- audit_log -------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `username`    VARCHAR(50)  NOT NULL,
  `action`      VARCHAR(30)  NOT NULL,
  `entity`      VARCHAR(30)  NOT NULL DEFAULT 'player',
  `entity_id`   INT UNSIGNED DEFAULT NULL,
  `details`     VARCHAR(500) DEFAULT NULL,
  `ip_address`  VARCHAR(45)  DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created_at` (`created_at`),
  KEY `idx_audit_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
