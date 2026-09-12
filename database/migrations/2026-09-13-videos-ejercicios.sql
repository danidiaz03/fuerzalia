-- Vídeos de demostración por ejercicio (enlace de YouTube o Vimeo).
-- Idempotente: se puede importar más de una vez sin efecto.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exercises' AND COLUMN_NAME = 'video_url');
SET @sql := IF(@col = 0, 'ALTER TABLE `exercises` ADD COLUMN `video_url` VARCHAR(255) NULL DEFAULT NULL COMMENT ''Enlace de YouTube o Vimeo con la técnica'' AFTER `media_credit`', 'SELECT ''La columna video_url ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
