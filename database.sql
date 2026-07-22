CREATE DATABASE IF NOT EXISTS `crud`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `crud`;

DROP TABLE IF EXISTS `players`;
CREATE TABLE `players` (
  `id`        INT(11)      NOT NULL AUTO_INCREMENT,
  `firstname` VARCHAR(100) NOT NULL,
  `lastname`  VARCHAR(100) NOT NULL,
  `age`       INT(3)       NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `players` (`firstname`, `lastname`, `age`) VALUES
  ('Bob',    'Baker',   14),
  ('Tim',    'Thomas',  15),
  ('Rachel', 'Roberts', 16),
  ('Sam',    'Smith',   17);

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
