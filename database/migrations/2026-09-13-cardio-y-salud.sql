-- =====================================================================
-- Fuerzalia - Migración: cardio, sueño, recuperación, ciclo y API de salud.
--
-- Añade:
--   1. activities   -> cardio y actividades (correr, bici, nadar...)
--   2. sleep_logs   -> sueño de cada noche
--   3. cycle_logs   -> ciclo menstrual (opcional, apagado por defecto)
--   4. api_tokens   -> tokens personales para Atajos de iOS / Health Auto Export
--   5. users.cycle_enabled -> el interruptor de Perfil > Salud
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya lo incluye todo.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y la columna se comprueba antes de añadirla.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. activities: cardio y actividades con duración.
--
-- Separadas de workout_sessions a propósito: un entreno de gimnasio se
-- mide en series y el cardio en minutos, distancia y pulsaciones. Meter
-- las dos cosas en la misma tabla obligaba a dejar media tabla vacía.
--
-- external_id es el identificador del registro en el aparato de origen
-- (el UUID del HKWorkout de Apple Salud, o el id que manda Health Auto
-- Export). Es único POR USUARIO: así, importar dos veces el mismo export
-- no duplica nada. Lo que se mete a mano lo deja a NULL, y MySQL permite
-- tantos NULL como quiera en un índice único.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activities` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `activity_date` DATE         NOT NULL,
    `kind`          ENUM('run','bike','swim','walk','row','hiit','other') NOT NULL DEFAULT 'other',
    `duration_sec`  INT UNSIGNED NOT NULL COMMENT 'Duración en segundos',
    `distance_m`    INT UNSIGNED NULL DEFAULT NULL COMMENT 'Distancia en metros; NULL si no aplica',
    `avg_hr`        SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Frecuencia cardiaca media (ppm)',
    `kcal`          SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Calorías; si no vienen, se estiman por MET',
    `source`        ENUM('manual','apple_health','import','api') NOT NULL DEFAULT 'manual',
    `external_id`   VARCHAR(64)  NULL DEFAULT NULL COMMENT 'Id del registro en el origen, para no duplicar',
    `notes`         VARCHAR(255) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_activities_external` (`user_id`, `external_id`),
    KEY `idx_activities_user_date` (`user_id`, `activity_date`),
    CONSTRAINT `fk_activities_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 2. sleep_logs: una fila por NOCHE.
--
-- sleep_date es el día en que TERMINA esa noche: si te acuestas el lunes
-- y te levantas el martes, la fila es del martes. Es el criterio de Apple
-- Salud y el que la gente espera al mirar «cuánto dormí anoche».
--
-- Un único registro por noche (índice único): volver a guardar la misma
-- noche sobrescribe, como en body_weights.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sleep_logs` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `sleep_date`  DATE         NOT NULL COMMENT 'El día en que TERMINA esa noche',
    `in_bed_min`  SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Minutos en la cama',
    `asleep_min`  SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Minutos dormido de verdad',
    `deep_min`    SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Sueño profundo',
    `rem_min`     SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Sueño REM',
    `quality`     TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Cómo te has levantado, de 1 a 5',
    `source`      ENUM('manual','apple_health','import','api') NOT NULL DEFAULT 'manual',
    `external_id` VARCHAR(64)  NULL DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sleep_logs_night` (`user_id`, `sleep_date`),
    KEY `idx_sleep_logs_user` (`user_id`, `sleep_date`),
    CONSTRAINT `fk_sleep_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 3. cycle_logs: reglas anotadas, para estimar la fase del ciclo.
--
-- Es opcional y viene apagado: la tabla solo se llena si la persona
-- enciende el interruptor de Perfil > Salud. Se guarda lo mínimo (cuándo
-- empezó y cuándo terminó cada regla), nada más.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cycle_logs` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `period_start` DATE         NOT NULL,
    `period_end`   DATE         NULL DEFAULT NULL,
    `notes`        VARCHAR(255) NULL DEFAULT NULL,
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cycle_logs_start` (`user_id`, `period_start`),
    KEY `idx_cycle_logs_user` (`user_id`, `period_start`),
    CONSTRAINT `fk_cycle_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 4. api_tokens: tokens personales de la API de salud.
--
-- Del token solo se guarda el hash SHA-256, igual que con una contraseña:
-- si alguien se lleva la base de datos, no se lleva ningún token usable.
-- El valor completo se enseña UNA sola vez, al crearlo.
--
-- window_started_at y window_count llevan la cuenta del límite de
-- peticiones por hora sin necesidad de otra tabla: cuando la ventana
-- caduca, el contador se reinicia.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `api_tokens` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED NOT NULL,
    `name`              VARCHAR(60)  NOT NULL COMMENT 'Para reconocerlo: «iPhone de Ana»',
    `token_hash`        CHAR(64)     NOT NULL COMMENT 'SHA-256 del token; el token en claro no se guarda',
    `last_used_at`      DATETIME     NULL DEFAULT NULL,
    `window_started_at` DATETIME     NULL DEFAULT NULL COMMENT 'Inicio de la ventana del límite por hora',
    `window_count`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at`        DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_tokens_hash` (`token_hash`),
    KEY `idx_api_tokens_user` (`user_id`, `revoked_at`),
    CONSTRAINT `fk_api_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 5. users.cycle_enabled: el interruptor de Perfil > Salud.
--
-- Se comprueba antes de añadirla para que la migración se pueda ejecutar
-- más de una vez (MySQL 8 no admite ADD COLUMN IF NOT EXISTS).
-- ---------------------------------------------------------------------
SET @existe := (
    SELECT COUNT(*) FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'cycle_enabled'
);

SET @sql := IF(
    @existe = 0,
    'ALTER TABLE `users` ADD COLUMN `cycle_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = seguimiento del ciclo menstrual activado'' AFTER `public_indexable`',
    'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fin de la migración.
