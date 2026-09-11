-- =====================================================================
-- Fuerzalia - Migración: gimnasio avanzado.
--
-- Añade lo que necesitan cuatro mejoras del módulo de gimnasio:
--
--   1. Superseries y circuitos      -> routine_exercises.superset_group
--   2. Notas por ejercicio          -> tabla exercise_notes
--   3. Récords del resumen final    -> tabla personal_records
--
-- (Las series de calentamiento no necesitan esquema nuevo: ya existía
--  la columna workout_sets.is_warmup.)
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y la columna nueva se prepara solo si no existe todavía
-- (MySQL no admite ADD COLUMN IF NOT EXISTS). Sin procedimientos
-- almacenados a propósito: en hosting compartido el usuario de la base
-- no siempre puede crearlos.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. routine_exercises.superset_group
--
-- Una letra (A, B, C…) que agrupa ejercicios CONSECUTIVOS del mismo día.
-- NULL = ejercicio suelto, como hasta ahora. Al entrenar, los ejercicios
-- de un mismo grupo se encadenan y el descanso solo se propone al
-- terminar la vuelta.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routine_exercises' AND COLUMN_NAME = 'superset_group'),
    'DO 0',
    'ALTER TABLE `routine_exercises` ADD COLUMN `superset_group` CHAR(1) NULL DEFAULT NULL COMMENT ''Letra de superserie (A, B, C…); NULL = ejercicio suelto'' AFTER `position`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- 2. exercise_notes: la chuleta de cada ejercicio, por usuario.
--
-- «Agarre estrecho, banco en 2». Se escribe una vez y acompaña al
-- ejercicio en todos los entrenos. Una nota por usuario y ejercicio.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `exercise_notes` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `exercise_id` INT UNSIGNED NOT NULL,
    `note`        VARCHAR(500) NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_exercise_notes_user_exercise` (`user_id`, `exercise_id`),
    KEY `idx_exercise_notes_exercise` (`exercise_id`),
    CONSTRAINT `fk_exercise_notes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exercise_notes_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 3. personal_records: los récords que se detectan al cerrar un entreno.
--
-- kind dice de qué récord se trata:
--   weight  peso máximo levantado en una serie de ese ejercicio
--   e1rm    mejor 1RM estimado (fórmula de Epley)
--   volume  mayor volumen (peso × reps) del ejercicio en una sesión
--
-- Se guardan para que el resumen, la ficha del ejercicio y la pantalla de
-- progreso puedan mostrarlos sin recalcular todo el historial. Si se
-- reabre y se vuelve a cerrar una sesión, sus récords se recalculan.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `personal_records` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `exercise_id` INT UNSIGNED NOT NULL,
    `kind`        ENUM('weight','e1rm','volume') NOT NULL,
    `value`       DECIMAL(10,2) NOT NULL,
    `session_id`  INT UNSIGNED NULL DEFAULT NULL,
    `achieved_at` DATETIME NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_personal_records_user_exercise` (`user_id`, `exercise_id`, `kind`, `achieved_at`),
    KEY `idx_personal_records_session` (`session_id`),
    CONSTRAINT `fk_personal_records_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_personal_records_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_personal_records_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
