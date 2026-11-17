-- Semana de descarga: propuesta tras varias semanas seguidas entrenando.
-- Idempotente: se puede importar más de una vez sin efecto.
CREATE TABLE IF NOT EXISTS `deload_weeks` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `starts_on`  DATE NOT NULL,
    `ends_on`    DATE NOT NULL COMMENT 'Último día incluido',
    `status`     ENUM('active','skipped') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_deload_weeks_user` (`user_id`, `status`, `ends_on`),
    CONSTRAINT `fk_deload_weeks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
