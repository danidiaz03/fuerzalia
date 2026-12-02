-- Entrar con Google: el identificador de la cuenta de Google (claim «sub»)
-- y si la cuenta tiene una contraseña que su dueño conozca. Las cuentas
-- creadas con Google llevan una contraseña aleatoria que nadie sabe
-- (has_password = 0) hasta que crean una en el perfil o con «recuperar».
-- Idempotente: se puede importar más de una vez sin efecto.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_sub');
SET @sql := IF(@col = 0, 'ALTER TABLE `users` ADD COLUMN `google_sub` VARCHAR(64) NULL DEFAULT NULL COMMENT ''Cuenta de Google enlazada (claim sub)'' AFTER `guest_expires_at`, ADD UNIQUE KEY `uq_users_google_sub` (`google_sub`)', 'SELECT ''La columna google_sub ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'has_password');
SET @sql := IF(@col = 0, 'ALTER TABLE `users` ADD COLUMN `has_password` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''0 = creada con Google, sin contraseña conocida'' AFTER `google_sub`', 'SELECT ''La columna has_password ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
