-- =====================================================================
-- Fuerzalia - Migración: avisos push en el móvil.
--
--   push_subscriptions  suscripciones Web Push de cada usuario (una por
--                       navegador o dispositivo).
--   push_prefs          preferencias de avisos y último día en que se
--                       envió cada tipo (una fila por usuario, creada
--                       al vuelo).
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye las dos tablas.
-- Se puede ejecutar más de una vez (CREATE TABLE IF NOT EXISTS).
-- =====================================================================

CREATE TABLE IF NOT EXISTS `push_subscriptions` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `endpoint`      VARCHAR(500) NOT NULL COMMENT 'URL que da el navegador; única por dispositivo',
    `endpoint_hash` CHAR(64)     NOT NULL COMMENT 'SHA-256 del endpoint: las URL son demasiado largas para un índice único',
    `p256dh`        VARCHAR(255) NOT NULL COMMENT 'Clave pública del navegador (base64url)',
    `auth`          VARCHAR(255) NOT NULL COMMENT 'Secreto de autenticación del navegador (base64url)',
    `user_agent`    VARCHAR(255) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_sent_at`  DATETIME     NULL DEFAULT NULL,
    `failures`      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Envíos fallidos seguidos; se borra al superar el límite',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_push_subscriptions_endpoint` (`endpoint_hash`),
    KEY `idx_push_subscriptions_user` (`user_id`),
    CONSTRAINT `fk_push_subscriptions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `push_prefs` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`          INT UNSIGNED NOT NULL,
    `push_workout`     TINYINT(1)  NOT NULL DEFAULT 1 COMMENT 'Recordar el entreno del día',
    `push_meals`       TINYINT(1)  NOT NULL DEFAULT 1 COMMENT 'Recordar apuntar las comidas si el día está vacío',
    `push_hour`        TINYINT UNSIGNED NOT NULL DEFAULT 9 COMMENT 'Hora (0-23) del recordatorio de entreno',
    `last_workout_on`  DATE        NULL DEFAULT NULL COMMENT 'Último día en que se envió el aviso de entreno',
    `last_meals_on`    DATE        NULL DEFAULT NULL COMMENT 'Último día en que se envió el aviso de comidas',
    `created_at`       TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_push_prefs_user` (`user_id`),
    CONSTRAINT `fk_push_prefs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
