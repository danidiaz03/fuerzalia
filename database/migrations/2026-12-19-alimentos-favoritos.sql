-- =====================================================================
-- Fuerzalia - Migración: alimentos favoritos
--
--   food_favorites   alimentos que cada usuario marca con la estrella
--                    (salen primero al buscar y tienen su propia lista)
--
-- Se puede ejecutar más de una vez sin problema. Desde cero no hace
-- falta: schema.sql ya incluye la tabla.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `food_favorites` (
    `user_id`    INT UNSIGNED NOT NULL,
    `food_id`    INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `food_id`),
    KEY `idx_food_favorites_food` (`food_id`),
    CONSTRAINT `fk_food_favorites_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_food_favorites_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
