-- Compartir un entreno con un QR o un enlace corto (/r/{token}).
--
--  - workout_links: cada enlace, con una foto del entreno (payload).
--  - workout_link_copies: qué rutina se ha copiado cada persona desde un
--    enlace, para no duplicarla si lo abre otra vez.
--
-- Solo crea tablas nuevas. Idempotente: se puede importar más de una vez.

CREATE TABLE IF NOT EXISTS `workout_links` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `token`          CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'Aleatorio; distingue mayúsculas',
    `user_id`        INT UNSIGNED NOT NULL COMMENT 'Quién comparte',
    `routine_day_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Compartido desde la rutina',
    `session_id`     INT UNSIGNED NULL DEFAULT NULL COMMENT 'Compartido desde un entreno en marcha',
    `payload`        JSON NOT NULL COMMENT 'Nombre del día y ejercicios con series, reps y descanso. Sin kilos ni notas',
    `show_name`      TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = quien lo abre ve el nombre de pila',
    `expires_at`     DATETIME NOT NULL,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_workout_links_token` (`token`),
    UNIQUE KEY `uq_workout_links_day` (`routine_day_id`),
    UNIQUE KEY `uq_workout_links_session` (`session_id`),
    KEY `idx_workout_links_user` (`user_id`),
    KEY `idx_workout_links_expires` (`expires_at`),
    CONSTRAINT `fk_workout_links_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_links_day`
        FOREIGN KEY (`routine_day_id`) REFERENCES `routine_days` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_links_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workout_link_copies` (
    `link_id`      INT UNSIGNED NOT NULL,
    `user_id`      INT UNSIGNED NOT NULL COMMENT 'Quién lo ha abierto y copiado',
    `routine_id`   INT UNSIGNED NOT NULL COMMENT 'Su copia',
    `payload_hash` CHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'Si el original cambia, se copia de nuevo',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`link_id`, `user_id`),
    KEY `idx_workout_link_copies_user` (`user_id`),
    KEY `idx_workout_link_copies_routine` (`routine_id`),
    CONSTRAINT `fk_workout_link_copies_link`
        FOREIGN KEY (`link_id`) REFERENCES `workout_links` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_link_copies_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_link_copies_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
