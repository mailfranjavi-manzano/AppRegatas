-- =============================================================
-- AppRegatas · Datos de demostración
-- Ejecutar DESPUÉS de master_schema.sql y tenant_schema.sql
-- =============================================================

-- -------------------------------------------------------------
-- Master: clubs demo
-- -------------------------------------------------------------
USE `appregatas_master`;

INSERT INTO `clubs` (`nombre`, `slug`, `db_name`, `smtp_host`, `smtp_port`, `smtp_from`, `smtp_name`, `activo`) VALUES
  ('Náutic Demo',  'nautic',   'appregatas_club_nautic',   NULL, 587, NULL, NULL, 1),
  ('Vela BCN Demo','vela-bcn', 'appregatas_club_vela_bcn', NULL, 587, NULL, NULL, 1);

-- super-admin: superadmin / Admin1234!
INSERT INTO `super_admins` (`username`, `password_hash`) VALUES
  ('superadmin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Nota: el hash anterior corresponde a 'password'. Cámbialo en producción.
-- Para generar: php -r "echo password_hash('Admin1234!', PASSWORD_BCRYPT, ['cost'=>12]);"

-- -------------------------------------------------------------
-- Tenant: Náutic Demo
-- -------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `appregatas_club_nautic`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `appregatas_club_nautic`;

-- Copiar schema tenant (en producción se ejecuta tenant_schema.sql por TenantService)

CREATE TABLE IF NOT EXISTS `users` (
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

CREATE TABLE IF NOT EXISTS `boat_types` (
  `id`         INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(80)    NOT NULL,
  `rating`     DECIMAL(8,3)   NOT NULL,
  `activo`     TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `boats` (
  `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `numero_vela`    VARCHAR(30)    NOT NULL,
  `boat_type_id`   INT UNSIGNED   NOT NULL,
  `rating_default` DECIMAL(8,3)   NOT NULL,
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

CREATE TABLE IF NOT EXISTS `regattas` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nombre`              VARCHAR(150)  NOT NULL,
  `lugar`               VARCHAR(120)  NULL DEFAULT NULL,
  `juez_nombre`         VARCHAR(120)  NULL DEFAULT NULL,
  `fecha_inicio`        DATE          NOT NULL,
  `max_mangas`          INT UNSIGNED  NOT NULL DEFAULT 3,
  `estado`              ENUM('borrador','publicada','cerrada') NOT NULL DEFAULT 'borrador',
  `resultados_publicos` TINYINT(1)    NOT NULL DEFAULT 0,
  `created_by`          INT UNSIGNED  NULL DEFAULT NULL,
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_regattas_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `entries` (
  `id`                  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `regatta_id`          INT UNSIGNED  NOT NULL,
  `boat_id`             INT UNSIGNED  NOT NULL,
  `rating_aplicado`     DECIMAL(8,3)  NOT NULL,
  `interseries`         TINYINT(1)    NOT NULL DEFAULT 0,
  `estado_inscripcion`  ENUM('provisional','definitiva') NOT NULL DEFAULT 'provisional',
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regatta_boat` (`regatta_id`, `boat_id`),
  CONSTRAINT `fk_entries_regatta`
    FOREIGN KEY (`regatta_id`) REFERENCES `regattas` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_entries_boat`
    FOREIGN KEY (`boat_id`) REFERENCES `boats` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `heats` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `regatta_id`   INT UNSIGNED  NOT NULL,
  `numero_manga` INT UNSIGNED  NOT NULL,
  `hora_salida`  DATETIME      NULL DEFAULT NULL,
  `estado`       ENUM('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regatta_manga` (`regatta_id`, `numero_manga`),
  CONSTRAINT `fk_heats_regatta`
    FOREIGN KEY (`regatta_id`) REFERENCES `regattas` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `results` (
  `id`                   INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `heat_id`              INT UNSIGNED   NOT NULL,
  `entry_id`             INT UNSIGNED   NOT NULL,
  `estado_resultado`     ENUM('OK','DNC','OCS','DNS','DNF','DSQ','RAF') NOT NULL DEFAULT 'DNC',
  `hora_llegada`         DATETIME       NULL DEFAULT NULL,
  `tiempo_real_seg`      INT            NULL DEFAULT NULL,
  `tiempo_corregido_seg` INT            NULL DEFAULT NULL,
  `posicion`             INT UNSIGNED   NULL DEFAULT NULL,
  `puntos`               DECIMAL(6,2)   NOT NULL DEFAULT 0.00,
  `comentarios`          TEXT           NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_heat_entry` (`heat_id`, `entry_id`),
  CONSTRAINT `fk_results_heat`
    FOREIGN KEY (`heat_id`) REFERENCES `heats` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_results_entry`
    FOREIGN KEY (`entry_id`) REFERENCES `entries` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Usuarios demo ----
-- Passwords son todos: Nautic1234!
-- Hash generado con: password_hash('Nautic1234!', PASSWORD_BCRYPT, ['cost'=>12])
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`, `nombre_completo`) VALUES
  ('admin',   'admin@nautic.test',   '$2y$12$TKh8H1.PfunCkpgyggq54uoX0H6pq3lFO4eCsyWsZ1vSJtL6yU1qm', 'admin',   'Administrador Náutic'),
  ('juez',    'juez@nautic.test',    '$2y$12$TKh8H1.PfunCkpgyggq54uoX0H6pq3lFO4eCsyWsZ1vSJtL6yU1qm', 'juez',    'Juez Principal'),
  ('oficial', 'oficial@nautic.test', '$2y$12$TKh8H1.PfunCkpgyggq54uoX0H6pq3lFO4eCsyWsZ1vSJtL6yU1qm', 'oficial', 'Oficial de Llegadas');

-- ---- Tipos de barco ----
INSERT INTO `boat_types` (`nombre`, `rating`) VALUES
  ('Tornado', 0.820),
  ('F18',     0.880);

-- ---- Barcos ----
INSERT INTO `boats` (`numero_vela`, `boat_type_id`, `rating_default`, `nombre_patron`, `nombre_proel`, `club`, `nombre_barco`) VALUES
  ('C42',  1, 0.820, 'García López, Carlos',  'López Ruiz, Ana',      'Club Náutic Demo', 'Tramontana'),
  ('T77',  2, 0.880, 'Ruiz Mora, Javier',     'Mora Sánchez, Laura',  'Club Náutic Demo', 'Mistral'),
  ('F15',  2, 0.880, 'Pérez Vila, Tomàs',     'Vila Ferrer, Marta',   'Club Náutic Demo', 'Tramuntana II'),
  ('T99',  1, 0.820, 'Sánchez Ferrer, Pedro', 'Ferrer Gil, Cristina', 'Club Náutic Demo', 'Levante');

-- ---- Regata demo ----
INSERT INTO `regattas` (`nombre`, `lugar`, `juez_nombre`, `fecha_inicio`, `max_mangas`, `estado`, `resultados_publicos`, `created_by`) VALUES
  ('Trofeo Verano Demo', 'Puerto Deportivo Norte', 'Juez Principal', '2026-07-15', 3, 'publicada', 1, 1);

-- ---- Inscripciones ----
INSERT INTO `entries` (`regatta_id`, `boat_id`, `rating_aplicado`, `interseries`, `estado_inscripcion`) VALUES
  (1, 1, 0.820, 0, 'definitiva'),
  (1, 2, 0.880, 0, 'definitiva'),
  (1, 3, 0.880, 0, 'definitiva'),
  (1, 4, 0.820, 0, 'definitiva');

-- ---- Mangas ----
INSERT INTO `heats` (`regatta_id`, `numero_manga`, `hora_salida`, `estado`) VALUES
  (1, 1, '2026-07-15 10:30:00', 'cerrada'),
  (1, 2, '2026-07-15 12:00:00', 'cerrada'),
  (1, 3, NULL,                  'abierta');

-- ---- Resultados Manga 1 ----
-- N2=4, N1=3 (C42=DNC, resto presentados)
-- OK order by corregido: T99, F15, T77; C42 DNC
-- C42 DNC => puntos = N2+1 = 5
-- Tiempos reales (seg): T99=1800, F15=1920, T77=2100
-- Corregidos: T99=round(1800*0.820)=1476, F15=round(1920*0.880)=1690, T77=round(2100*0.880)=1848
INSERT INTO `results` (`heat_id`, `entry_id`, `estado_resultado`, `hora_llegada`, `tiempo_real_seg`, `tiempo_corregido_seg`, `posicion`, `puntos`) VALUES
  (1, 1, 'DNC', NULL,                     NULL, NULL, NULL, 5.00),   -- C42 DNC
  (1, 2, 'OK',  '2026-07-15 10:65:00',    2100, 1848,   3,  3.00),   -- T77 3º
  (1, 3, 'OK',  '2026-07-15 10:62:00',    1920, 1690,   2,  2.00),   -- F15 2º
  (1, 4, 'OK',  '2026-07-15 11:00:00',    1800, 1476,   1,  1.00);   -- T99 1º

-- Corregir hora_llegada con valores válidos
UPDATE `results` SET `hora_llegada` = '2026-07-15 11:05:00' WHERE `heat_id`=1 AND `entry_id`=2;
UPDATE `results` SET `hora_llegada` = '2026-07-15 11:02:00' WHERE `heat_id`=1 AND `entry_id`=3;

-- ---- Resultados Manga 2 ----
-- N2=4, N1=3 (T77=DNF, resto OK incluyendo C42)
-- T77 DNF => puntos = N1+1 = 4
-- Tiempos reales (seg): C42=1740, F15=1860, T99=1950
-- Corregidos: C42=round(1740*0.820)=1427, F15=round(1860*0.880)=1637, T99=round(1950*0.820)=1599
-- Orden: C42(1427) < T99(1599) < F15(1637)
INSERT INTO `results` (`heat_id`, `entry_id`, `estado_resultado`, `hora_llegada`, `tiempo_real_seg`, `tiempo_corregido_seg`, `posicion`, `puntos`) VALUES
  (2, 1, 'OK',  '2026-07-15 12:29:00', 1740, 1427, 1, 1.00),   -- C42 1º
  (2, 2, 'DNF', NULL,                  NULL, NULL,  NULL, 4.00), -- T77 DNF
  (2, 3, 'OK',  '2026-07-15 12:31:00', 1860, 1637, 3, 3.00),   -- F15 3º
  (2, 4, 'OK',  '2026-07-15 12:32:30', 1950, 1599, 2, 2.00);   -- T99 2º

-- Con 2 mangas cerradas (< 3): no hay descarte aún.
-- Clasificación provisional:
--   C42: 5+1=6 pts (1º manga2)
--   T99: 1+2=3 pts (1º manga1)  ← LÍDER
--   F15: 2+3=5 pts
--   T77: 3+4=7 pts
