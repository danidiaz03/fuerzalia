-- Cambiar un ejercicio por otro solo en un entreno («la máquina está
-- ocupada»). Idempotente: se puede importar más de una vez.
CREATE TABLE IF NOT EXISTS `workout_swaps` (
    `session_id`          INT UNSIGNED NOT NULL,
    `routine_exercise_id` INT UNSIGNED NOT NULL COMMENT 'El hueco de la rutina que se sustituye',
    `exercise_id`         INT UNSIGNED NOT NULL COMMENT 'El ejercicio que se hace en su lugar',
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`session_id`, `routine_exercise_id`),
    CONSTRAINT `fk_workout_swaps_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_swaps_routine_exercise`
        FOREIGN KEY (`routine_exercise_id`) REFERENCES `routine_exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_swaps_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
