-- Biblioteca pública de rutinas: publicar una rutina propia para que
-- cualquiera la vea y la copie. Idempotente: se puede importar más de una vez.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND COLUMN_NAME = 'published_at');
SET @sql := IF(@col = 0, 'ALTER TABLE `routines` ADD COLUMN `published_at` DATETIME NULL DEFAULT NULL COMMENT ''En la biblioteca pública desde esta fecha'' AFTER `is_demo`, ADD COLUMN `library_level` ENUM(''beginner'',''intermediate'',''advanced'') NULL DEFAULT NULL COMMENT ''Nivel declarado al publicar'' AFTER `published_at`, ADD COLUMN `library_copies` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT ''Personas distintas que la han copiado de la biblioteca'' AFTER `library_level`, ADD KEY `idx_routines_published` (`published_at`)', 'SELECT ''La biblioteca ya está en routines''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS `routine_library_copies` (
    `routine_id` INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `copy_id`    INT UNSIGNED NULL DEFAULT NULL COMMENT 'La copia creada (NULL si ya la borró)',
    `copied_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`routine_id`, `user_id`),
    KEY `idx_library_copies_user` (`user_id`),
    CONSTRAINT `fk_library_copies_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_copies_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_copies_copy`
        FOREIGN KEY (`copy_id`) REFERENCES `routines` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
