-- =====================================================================
-- Fuerzalia - Migración: clave de API del asistente por usuario.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye la tabla.
-- Se puede ejecutar más de una vez (CREATE TABLE IF NOT EXISTS).
-- =====================================================================

CREATE TABLE IF NOT EXISTS `user_ai_settings` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `provider`     ENUM('anthropic','openai') NOT NULL DEFAULT 'anthropic',
    `model`        VARCHAR(80)  NOT NULL DEFAULT '' COMMENT 'Identificador del modelo en el proveedor',
    `api_key_enc`  TEXT         NULL DEFAULT NULL COMMENT 'Clave cifrada; nunca en claro',
    `api_key_hint` VARCHAR(8)   NULL DEFAULT NULL COMMENT 'Últimos caracteres, para saber cuál hay guardada',
    `verified_at`  DATETIME     NULL DEFAULT NULL COMMENT 'Última vez que la clave respondió bien',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_ai_settings_user` (`user_id`),
    CONSTRAINT `fk_user_ai_settings_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
