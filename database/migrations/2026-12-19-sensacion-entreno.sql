-- Entreno: «¿Cómo te has sentido?» en el resumen y «Quitar de este
-- entreno» en las opciones del ejercicio.
--
--  - workout_sessions.feeling: cómo se ha sentido la persona al terminar,
--    del 1 (muy fácil) al 5 (al límite). NULL = no lo ha dicho.
--  - workout_skips: huecos de la rutina quitados SOLO de un entreno. La
--    rutina no se toca; el próximo día el ejercicio vuelve a salir.
--
-- Idempotente: se puede importar más de una vez sin efecto (MySQL y MariaDB).
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workout_sessions' AND COLUMN_NAME = 'feeling');
SET @sql := IF(@col = 0, 'ALTER TABLE `workout_sessions` ADD COLUMN `feeling` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT ''Cómo se ha sentido: 1 muy fácil … 5 al límite; NULL = sin decir'' AFTER `notes`', 'SELECT ''La columna feeling ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS `workout_skips` (
    `session_id`          INT UNSIGNED NOT NULL,
    `routine_exercise_id` INT UNSIGNED NOT NULL COMMENT 'El hueco de la rutina que hoy no se hace',
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`session_id`, `routine_exercise_id`),
    KEY `idx_workout_skips_routine_exercise` (`routine_exercise_id`),
    CONSTRAINT `fk_workout_skips_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_skips_routine_exercise`
        FOREIGN KEY (`routine_exercise_id`) REFERENCES `routine_exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
