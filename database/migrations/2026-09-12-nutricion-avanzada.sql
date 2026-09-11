-- =====================================================================
-- Fuerzalia - Migración: nutrición avanzada.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya lo incluye todo.
--
-- Qué añade:
--   1. meal_entries: fiber_g, sugar_g, salt_g, saturated_fat_g. Son el
--      snapshot de micronutrientes de cada entrada del diario, igual que
--      ya se congelan kcal y macros. NULL = ese alimento no traía el dato.
--   2. ai_conversations / ai_usage_daily: nuevo tipo de petición
--      'recipes' (ideas de recetas con lo que tienes en la nevera).
--
-- Se puede ejecutar más de una vez: MySQL no admite ADD COLUMN IF NOT
-- EXISTS, así que cada ALTER se prepara solo si la columna no está
-- todavía (se consulta information_schema). Sin procedimientos
-- almacenados a propósito: en hosting compartido el usuario de la base
-- no siempre puede crearlos.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos >
-- Importar > elegir este archivo > Continuar.
--
-- Las entradas ya registradas se quedan con los micronutrientes a NULL:
-- sus macros están congelados y no se puede reconstruir el dato sin
-- inventarlo. Los resúmenes lo indican («faltan datos en N entradas»).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Micronutrientes congelados en cada entrada del diario
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'fiber_g'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `fiber_g` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Fibra de esta entrada; NULL si el alimento no la trae'' AFTER `fat_g`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'sugar_g'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `sugar_g` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Azúcares de esta entrada; NULL si el alimento no los trae'' AFTER `fiber_g`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'salt_g'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `salt_g` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Sal de esta entrada; NULL si el alimento no la trae'' AFTER `sugar_g`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'saturated_fat_g'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `saturated_fat_g` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Grasa saturada de esta entrada; NULL si el alimento no la trae'' AFTER `salt_g`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. Nuevo tipo de petición a la IA: 'recipes'
-- ---------------------------------------------------------------------
ALTER TABLE `ai_conversations`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes') NOT NULL DEFAULT 'chat';

ALTER TABLE `ai_usage_daily`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes') NOT NULL;
