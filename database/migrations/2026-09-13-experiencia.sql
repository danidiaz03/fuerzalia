-- =====================================================================
-- Fuerzalia - Migración: experiencia de uso
--
--   user_profiles.dashboard_layout  orden y tarjetas ocultas del inicio (JSON)
--   user_profiles.appearance        acento, tamaño de letra y contraste (JSON)
--   is_demo en workout_sessions, meal_entries, body_weights, routines,
--   water_logs y fasting_windows: 1 = fila creada por «Cargar una semana
--   de ejemplo» (DemoDataService). No cuenta para logros ni retos y se
--   borra entera desde el aviso del inicio.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye todo esto.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

-- --- user_profiles ----------------------------------------------------

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'dashboard_layout'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `user_profiles` ADD COLUMN `dashboard_layout` JSON NULL DEFAULT NULL COMMENT 'Orden y tarjetas ocultas del inicio'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'appearance'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `user_profiles` ADD COLUMN `appearance` JSON NULL DEFAULT NULL COMMENT 'Acento, tamaño de letra y alto contraste'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --- is_demo en las tablas de datos -----------------------------------

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `routines` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workout_sessions' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `workout_sessions` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `meal_entries` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'body_weights' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `body_weights` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'water_logs' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `water_logs` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @tiene := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fasting_windows' AND COLUMN_NAME = 'is_demo'
);
SET @sql := IF(@tiene = 0,
    "ALTER TABLE `fasting_windows` ADD COLUMN `is_demo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Fin de la migración.
