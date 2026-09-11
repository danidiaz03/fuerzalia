-- =====================================================================
-- Fuerzalia - Migración: retos con amigos y perfil público opcional.
--
--   challenges               retos: título, tipo de meta, objetivo y periodo.
--   challenge_participants   quién participa, su estado y su posición en
--                            el ranking la última vez que se revisó.
--   users.public_*           perfil público de solo lectura en /u/{slug}.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya lo incluye todo.
-- Se puede ejecutar más de una vez (CREATE TABLE IF NOT EXISTS y columnas
-- comprobadas antes de añadirse, igual que el resto de migraciones).
-- =====================================================================

CREATE TABLE IF NOT EXISTS `challenges` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id`   INT UNSIGNED NOT NULL,
    `title`      VARCHAR(150) NOT NULL,
    `kind`       ENUM('workouts','sets','volume_kg','meals_logged','weight_logs','streak_days') NOT NULL,
    `goal`       INT UNSIGNED NOT NULL COMMENT 'Meta a alcanzar en la unidad de "kind"',
    `starts_on`  DATE NOT NULL,
    `ends_on`    DATE NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_challenges_owner` (`owner_id`),
    KEY `idx_challenges_ends` (`ends_on`),
    CONSTRAINT `chk_challenges_fechas` CHECK (`ends_on` >= `starts_on`),
    CONSTRAINT `fk_challenges_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `challenge_participants` (
    `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `challenge_id`          INT UNSIGNED NOT NULL,
    `user_id`               INT UNSIGNED NOT NULL,
    `status`                ENUM('invited','accepted','declined') NOT NULL DEFAULT 'invited',
    `joined_at`             DATETIME NULL DEFAULT NULL COMMENT 'Cuándo aceptó la invitación',
    `last_rank`             TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Posición en el ranking la última vez que se revisó',
    `last_rank_checked_on`  DATE NULL DEFAULT NULL,
    `created_at`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_challenge_participants` (`challenge_id`, `user_id`),
    KEY `idx_challenge_participants_user` (`user_id`, `status`),
    CONSTRAINT `fk_challenge_participants_challenge`
        FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_challenge_participants_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Columnas del perfil público en `users`. MySQL no admite ADD COLUMN IF
-- NOT EXISTS en todas las versiones que puede haber en Hostinger, así que
-- cada ALTER se prepara solo si la columna no existe todavía.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_slug'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_slug` VARCHAR(30) NULL DEFAULT NULL COMMENT ''Minúsculas, números y guiones; único'' AFTER `password_changed_at`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uq_users_public_slug'),
    'DO 0',
    'ALTER TABLE `users` ADD UNIQUE KEY `uq_users_public_slug` (`public_slug`)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_enabled'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = la página /u/{slug} es visible'' AFTER `public_slug`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_show_prs'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_show_prs` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Enseñar los récords personales'' AFTER `public_enabled`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_show_routine'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_show_routine` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Enseñar la rutina activa en solo lectura'' AFTER `public_show_prs`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_show_streak'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_show_streak` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Enseñar la racha de días seguidos'' AFTER `public_show_routine`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'public_indexable'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `public_indexable` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''0 = pide a los buscadores que no la indexen (noindex)'' AFTER `public_show_streak`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
