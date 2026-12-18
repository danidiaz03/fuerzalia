-- Alta de entrenador (rediseño «Patio», diciembre de 2026).
--
--   - coach_profiles: el perfil profesional que ven los clientes (nombre
--     visible, especialidades, una frase y foto opcional) con el enlace
--     propio /e/{slug} y un código corto para apuntarse.
--   - coach_invites: invitaciones por email, también a quien aún no tiene
--     cuenta; la lista «sin aceptar» con su «Reenviar».
--   - coach_clients.share_*: qué deja ver cada cliente a su entrenador
--     (entrenos, comidas, peso y medidas, fotos del check-in).
--   - coach_programs.open_ended: programas «sin fin».
--   - program_assignments: objetivos de calorías y proteína, día del
--     check-in y mensaje de bienvenida de cada cliente.
--
-- Idempotente: se puede importar más de una vez sin efecto.

CREATE TABLE IF NOT EXISTS `coach_profiles` (
    `user_id`      INT UNSIGNED NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `slug`         VARCHAR(40)  NOT NULL COMMENT 'Enlace propio: /e/{slug}',
    `code`         VARCHAR(12)  NOT NULL COMMENT 'Código corto, p. ej. RAUL-48',
    `specialties`  VARCHAR(255) NULL DEFAULT NULL COMMENT 'Claves separadas por comas',
    `bio`          VARCHAR(200) NULL DEFAULT NULL,
    `photo_path`   VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ruta relativa de la foto (uploads/progreso/{id}/...)',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_coach_profiles_slug` (`slug`),
    UNIQUE KEY `uq_coach_profiles_code` (`code`),
    CONSTRAINT `fk_coach_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coach_invites` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`     INT UNSIGNED NOT NULL,
    `email`        VARCHAR(190) NOT NULL,
    `status`       ENUM('pending','accepted','cancelled') NOT NULL DEFAULT 'pending',
    `send_count`   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at`  DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_invites_pair` (`coach_id`, `email`),
    KEY `idx_coach_invites_email` (`email`, `status`),
    CONSTRAINT `fk_coach_invites_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permisos por tipo de dato. Las relaciones que ya existían conservan lo
-- que veían (todo a 1); las nuevas los fija el cliente al aceptar.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_clients' AND COLUMN_NAME = 'share_workouts');
SET @sql := IF(@col = 0, 'ALTER TABLE `coach_clients` ADD COLUMN `share_workouts` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Ve sus entrenos'' AFTER `notes`, ADD COLUMN `share_meals` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Ve sus comidas'' AFTER `share_workouts`, ADD COLUMN `share_body` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Ve su peso y medidas'' AFTER `share_meals`, ADD COLUMN `share_photos` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Ve las fotos del check-in'' AFTER `share_body`', 'SELECT ''Las columnas share_* ya existen''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_programs' AND COLUMN_NAME = 'open_ended');
SET @sql := IF(@col = 0, 'ALTER TABLE `coach_programs` ADD COLUMN `open_ended` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = sin fin: no se termina nunca'' AFTER `weeks`', 'SELECT ''La columna open_ended ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'program_assignments' AND COLUMN_NAME = 'target_kcal');
SET @sql := IF(@col = 0, 'ALTER TABLE `program_assignments` ADD COLUMN `target_kcal` SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT ''Calorías al día que propone el entrenador'' AFTER `last_advanced_on`, ADD COLUMN `target_protein_g` SMALLINT UNSIGNED NULL DEFAULT NULL AFTER `target_kcal`, ADD COLUMN `checkin_day` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT ''1 = lunes … 7 = domingo'' AFTER `target_protein_g`, ADD COLUMN `welcome_message` VARCHAR(1000) NULL DEFAULT NULL AFTER `checkin_day`', 'SELECT ''Las columnas de objetivos ya existen''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
