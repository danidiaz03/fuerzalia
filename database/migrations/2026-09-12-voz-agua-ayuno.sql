-- =====================================================================
-- Fuerzalia - Migración: registro de series por voz, agua y ayuno intermitente
--
--   users.water_goal_ml           objetivo diario de agua, en ml (por defecto 2000)
--   users.fasting_protocol        protocolo de ayuno elegido en el perfil
--   users.fasting_custom_hours    horas objetivo cuando el protocolo es "personalizado"
--   push_prefs.water_reminder*    aviso «¿Has bebido agua?» y su hora
--   push_prefs.fasting_reminder   aviso al cumplir el objetivo de un ayuno
--   water_logs                   registros de agua bebida
--   fasting_windows               ventanas de ayuno intermitente
--
-- El registro de series por voz no toca la base de datos (usa el mismo
-- endpoint POST /gym/entrenos/{id}/series de siempre).
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye todo esto.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

-- --- users --------------------------------------------------------------

SET @has_water_goal := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'water_goal_ml'
);
SET @sql := IF(@has_water_goal = 0,
    'ALTER TABLE `users` ADD COLUMN `water_goal_ml` INT UNSIGNED NOT NULL DEFAULT 2000 AFTER `password_changed_at`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fasting_protocol := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fasting_protocol'
);
SET @sql := IF(@has_fasting_protocol = 0,
    "ALTER TABLE `users` ADD COLUMN `fasting_protocol` ENUM('none','16_8','18_6','20_4','custom') NOT NULL DEFAULT 'none' AFTER `water_goal_ml`",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fasting_custom_hours := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'fasting_custom_hours'
);
SET @sql := IF(@has_fasting_custom_hours = 0,
    'ALTER TABLE `users` ADD COLUMN `fasting_custom_hours` TINYINT UNSIGNED NULL DEFAULT NULL AFTER `fasting_protocol`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --- push_prefs -----------------------------------------------------------

SET @has_water_reminder := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'push_prefs' AND COLUMN_NAME = 'water_reminder'
);
SET @sql := IF(@has_water_reminder = 0,
    'ALTER TABLE `push_prefs` ADD COLUMN `water_reminder` TINYINT(1) NOT NULL DEFAULT 0 AFTER `last_meals_on`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_water_reminder_hour := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'push_prefs' AND COLUMN_NAME = 'water_reminder_hour'
);
SET @sql := IF(@has_water_reminder_hour = 0,
    'ALTER TABLE `push_prefs` ADD COLUMN `water_reminder_hour` TINYINT UNSIGNED NOT NULL DEFAULT 17 AFTER `water_reminder`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_last_water_on := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'push_prefs' AND COLUMN_NAME = 'last_water_on'
);
SET @sql := IF(@has_last_water_on = 0,
    'ALTER TABLE `push_prefs` ADD COLUMN `last_water_on` DATE NULL DEFAULT NULL AFTER `water_reminder_hour`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fasting_reminder := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'push_prefs' AND COLUMN_NAME = 'fasting_reminder'
);
SET @sql := IF(@has_fasting_reminder = 0,
    'ALTER TABLE `push_prefs` ADD COLUMN `fasting_reminder` TINYINT(1) NOT NULL DEFAULT 1 AFTER `last_water_on`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --- tablas nuevas ----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `water_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `log_date`   DATE         NOT NULL,
    `ml`         SMALLINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_water_logs_user_date` (`user_id`, `log_date`),
    CONSTRAINT `fk_water_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fasting_windows` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `started_at`   DATETIME     NOT NULL,
    `ended_at`     DATETIME     NULL DEFAULT NULL,
    `target_hours` DECIMAL(4,1) NOT NULL,
    `notified_at`  DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo se avisó de que se cumplió el objetivo',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_fasting_windows_user` (`user_id`, `started_at`),
    CONSTRAINT `fk_fasting_windows_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
