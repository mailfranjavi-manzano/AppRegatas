-- =============================================================
-- AppRegatas · BD Maestra (appregatas_master)
-- PHP 8.2 + MySQL 8 · Multi-tenant
-- =============================================================

CREATE DATABASE IF NOT EXISTS `appregatas_master`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `appregatas_master`;

-- -------------------------------------------------------------
-- Clubs / Tenants
-- -------------------------------------------------------------
CREATE TABLE `clubs` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(60)  NOT NULL,
  `db_name`     VARCHAR(80)  NOT NULL,
  `smtp_host`   VARCHAR(120) NULL DEFAULT NULL,
  `smtp_user`   VARCHAR(120) NULL DEFAULT NULL,
  `smtp_pass`   VARCHAR(255) NULL DEFAULT NULL,
  `smtp_port`   SMALLINT     NOT NULL DEFAULT 587,
  `smtp_from`   VARCHAR(120) NULL DEFAULT NULL,
  `smtp_name`   VARCHAR(120) NULL DEFAULT NULL,
  `logo_path`   VARCHAR(255) NULL DEFAULT NULL,
  `activo`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug`    (`slug`),
  UNIQUE KEY `uq_db_name` (`db_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Super-administradores (gestión global de tenants)
-- -------------------------------------------------------------
CREATE TABLE `super_admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(60)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo`        TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
