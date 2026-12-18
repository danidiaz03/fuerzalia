-- Foto de perfil: ruta relativa del archivo (dentro de la carpeta
-- privada de fotos del usuario, public/uploads/progreso/{id}/, que niega
-- el acceso directo). Se sirve por /perfil/foto/{id}, que comprueba quién
-- la pide. NULL = sin foto: se ve la inicial del nombre.
-- Idempotente: se puede importar más de una vez sin efecto.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'avatar_path');
SET @sql := IF(@col = 0, 'ALTER TABLE `users` ADD COLUMN `avatar_path` VARCHAR(120) NULL DEFAULT NULL COMMENT ''Foto de perfil: ruta relativa; NULL = sin foto'' AFTER `has_password`', 'SELECT ''La columna avatar_path ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
