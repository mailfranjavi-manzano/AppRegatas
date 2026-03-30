-- =============================================================
-- AppRegatas · Schema Tenant (una BD por club)
-- Se ejecuta tras crear la BD: appregatas_club_{slug}
-- Reemplazar {DB_NAME} por el nombre real antes de ejecutar.
-- =============================================================

-- USE `appregatas_club_demo`;   -- descomentar y ajustar

-- -------------------------------------------------------------
-- Usuarios del club
-- -------------------------------------------------------------
CREATE TABLE `users` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `username`       VARCHAR(60)   NOT NULL,
  `email`          VARCHAR(120)  NOT NULL,
  `password_hash`  VARCHAR(255)  NOT NULL,
  `role`           ENUM('admin','juez','oficial') NOT NULL DEFAULT 'oficial',
  `nombre_completo` VARCHAR(120) NOT NULL DEFAULT '',
  `activo`         TINYINT(1)   NOT NULL DEFAULT 1,
  `reset_token`    VARCHAR(80)  NULL DEFAULT NULL,
  `reset_expires`  DATETIME     NULL DEFAULT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Tipos de barco (con rating TCF)
-- -------------------------------------------------------------
CREATE TABLE `boat_types` (
  `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(80)    NOT NULL,
  `rating`     DECIMAL(8,3)   NOT NULL COMMENT 'TCF típico 0.700-1.100',
  `activo`     TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Barcos
-- -------------------------------------------------------------
CREATE TABLE `boats` (
  `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `numero_vela`    VARCHAR(30)    NOT NULL,
  `boat_type_id`   INT UNSIGNED   NOT NULL,
  `rating_default` DECIMAL(8,3)   NOT NULL COMMENT 'Snapshot del tipo al crear/editar',
  `nombre_patron`  VARCHAR(120)   NOT NULL,
  `nombre_proel`   VARCHAR(120)   NOT NULL DEFAULT '',
  `club`           VARCHAR(120)   NOT NULL DEFAULT '',
  `nombre_barco`   VARCHAR(120)   NULL DEFAULT NULL,
  `foto_path`      VARCHAR(255)   NULL DEFAULT NULL,
  `notas`          TEXT           NULL DEFAULT NULL,
  `activo`         TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_numero_vela` (`numero_vela`),
  KEY `idx_boat_type` (`boat_type_id`),
  CONSTRAINT `fk_boats_type`
    FOREIGN KEY (`boat_type_id`) REFERENCES `boat_types` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Regatas
-- -------------------------------------------------------------
CREATE TABLE `regattas` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nombre`              VARCHAR(150)  NOT NULL,
  `lugar`               VARCHAR(120)  NULL DEFAULT NULL,
  `juez_nombre`         VARCHAR(120)  NULL DEFAULT NULL,
  `fecha_inicio`        DATE          NOT NULL,
  `max_mangas`          INT UNSIGNED  NOT NULL DEFAULT 3
                        COMMENT 'Número máximo de mangas configurado',
  `estado`              ENUM('borrador','publicada','cerrada') NOT NULL DEFAULT 'borrador',
  `resultados_publicos` TINYINT(1)    NOT NULL DEFAULT 0,
  `created_by`          INT UNSIGNED  NULL DEFAULT NULL,
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_estado`      (`estado`),
  KEY `idx_created_by`  (`created_by`),
  CONSTRAINT `fk_regattas_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Inscripciones (entries)
-- -------------------------------------------------------------
CREATE TABLE `entries` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `regatta_id`          INT UNSIGNED  NOT NULL,
  `boat_id`             INT UNSIGNED  NOT NULL,
  `rating_aplicado`     DECIMAL(8,3)  NOT NULL COMMENT 'Snapshot editable al inscribir',
  `interseries`         TINYINT(1)    NOT NULL DEFAULT 0,
  `estado_inscripcion`  ENUM('provisional','definitiva') NOT NULL DEFAULT 'provisional',
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regatta_boat` (`regatta_id`, `boat_id`),
  KEY `idx_regatta_id` (`regatta_id`),
  KEY `idx_boat_id`    (`boat_id`),
  CONSTRAINT `fk_entries_regatta`
    FOREIGN KEY (`regatta_id`) REFERENCES `regattas` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_entries_boat`
    FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Mangas (heats)
-- -------------------------------------------------------------
CREATE TABLE `heats` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `regatta_id`   INT UNSIGNED  NOT NULL,
  `numero_manga` INT UNSIGNED  NOT NULL,
  `hora_salida`  DATETIME      NULL DEFAULT NULL,
  `estado`       ENUM('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regatta_manga` (`regatta_id`, `numero_manga`),
  KEY `idx_regatta_id` (`regatta_id`),
  CONSTRAINT `fk_heats_regatta`
    FOREIGN KEY (`regatta_id`) REFERENCES `regattas` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Resultados por manga e inscrito
-- -------------------------------------------------------------
CREATE TABLE `results` (
  `id`                   INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `heat_id`              INT UNSIGNED   NOT NULL,
  `entry_id`             INT UNSIGNED   NOT NULL,
  `estado_resultado`     ENUM('OK','DNC','OCS','DNS','DNF','DSQ','RAF')
                         NOT NULL DEFAULT 'DNC',
  `hora_llegada`         DATETIME       NULL DEFAULT NULL,
  `tiempo_real_seg`      INT            NULL DEFAULT NULL,
  `tiempo_corregido_seg` INT            NULL DEFAULT NULL,
  `posicion`             INT UNSIGNED   NULL DEFAULT NULL,
  `puntos`               DECIMAL(6,2)   NOT NULL DEFAULT 0.00,
  `comentarios`          TEXT           NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_heat_entry` (`heat_id`, `entry_id`),
  KEY `idx_heat_id`  (`heat_id`),
  KEY `idx_entry_id` (`entry_id`),
  CONSTRAINT `fk_results_heat`
    FOREIGN KEY (`heat_id`) REFERENCES `heats` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_results_entry`
    FOREIGN KEY (`entry_id`) REFERENCES `entries` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
