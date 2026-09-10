-- =====================================================================
-- Fuerzalia - Migración: bienvenida en tres pasos y checklist del inicio.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye las dos columnas.
--
-- Añade a user_profiles:
--   onboarded_at    cuándo terminó (o saltó) la bienvenida. NULL = pendiente.
--   hide_checklist  1 si el usuario pulsó «Ocultar» en la tarjeta «Empieza bien».
--
-- Se puede ejecutar más de una vez: MySQL no admite ADD COLUMN IF NOT
-- EXISTS, así que cada ALTER se prepara solo si la columna no está todavía
-- (se consulta information_schema). Sin procedimientos almacenados a
-- propósito: en hosting compartido el usuario de la base no siempre puede
-- crearlos.
--
-- A los usuarios que ya existían se les marca la bienvenida como hecha en
-- el momento de añadir la columna: la bienvenida es para quien se acaba de
-- registrar, y a ellos les basta con la checklist del inicio. Ese UPDATE
-- solo se ejecuta la primera vez, cuando la columna se acaba de crear.
-- =====================================================================

SET @recien_creada := NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'onboarded_at'
);

SET @sql := IF(
    @recien_creada,
    'ALTER TABLE `user_profiles` ADD COLUMN `onboarded_at` DATETIME NULL DEFAULT NULL COMMENT ''Cuándo terminó o saltó la bienvenida; NULL = pendiente'' AFTER `notes`',
    'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    @recien_creada,
    'UPDATE `user_profiles` SET `onboarded_at` = `created_at` WHERE `onboarded_at` IS NULL',
    'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'hide_checklist'),
    'DO 0',
    'ALTER TABLE `user_profiles` ADD COLUMN `hide_checklist` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = el usuario ocultó la tarjeta «Empieza bien» del inicio'' AFTER `onboarded_at`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
