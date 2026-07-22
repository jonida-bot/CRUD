-- Full schema for the Shkolla student management system.
-- Import once:  mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS `crud`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `crud`;

DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `players`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------
-- users
-- ---------------------------------------------------------------
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  -- 'admin' may delete records and view the audit log; 'user' may create/edit.
  `role`       ENUM('admin','user') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- players (students)
-- ---------------------------------------------------------------
CREATE TABLE `players` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `firstname`  VARCHAR(100) NOT NULL,
  `lastname`   VARCHAR(100) NOT NULL,
  `age`        TINYINT UNSIGNED NOT NULL,
  `email`      VARCHAR(190) DEFAULT NULL,
  `class`      VARCHAR(50)  DEFAULT NULL,
  `status`     ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  -- Email is optional, but must be unique when present.
  UNIQUE KEY `uniq_players_email` (`email`),
  -- Indexes supporting search, filtering and sorting.
  KEY `idx_players_lastname` (`lastname`),
  KEY `idx_players_firstname` (`firstname`),
  KEY `idx_players_class` (`class`),
  KEY `idx_players_status` (`status`),
  KEY `idx_players_created_at` (`created_at`),
  -- Enforce the same age range the application validates.
  CONSTRAINT `chk_players_age` CHECK (`age` BETWEEN 5 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- audit_log : who changed what, and when
-- ---------------------------------------------------------------
CREATE TABLE `audit_log` (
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
  KEY `idx_audit_user` (`user_id`),
  -- Keep the log if a user is removed: null out the reference instead.
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Seed data
-- Default admin login:  admin / Admin123!
-- CHANGE THIS PASSWORD IMMEDIATELY AFTER THE FIRST LOGIN.
-- ---------------------------------------------------------------
INSERT INTO `users` (`username`, `password`, `role`) VALUES
  ('admin', '$2y$12$9vOCvVQaKJNdbHfCDLD.IuxopBjZA7VWIvWD3xGQi/s6kgAauOUZW', 'admin');

INSERT INTO `players` (`firstname`, `lastname`, `age`, `email`, `class`, `status`) VALUES
  ('Ana',    'Koci',    15, 'ana.koci@shkolla.al',    '9A',  'active'),
  ('Tim',    'Thomas',  15, 'tim.thomas@shkolla.al',  '9A',  'active'),
  ('Rachel', 'Roberts', 16, 'rachel.r@shkolla.al',    '10B', 'active'),
  ('Sam',    'Smith',   17, 'sam.smith@shkolla.al',   '11C', 'graduated');
