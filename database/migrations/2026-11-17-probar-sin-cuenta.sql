-- Probar sin cuenta: cuentas de invitado que caducan a las 24 horas.
-- Idempotente: se puede importar más de una vez sin efecto.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'guest_expires_at');
SET @sql := IF(@col = 0, 'ALTER TABLE `users` ADD COLUMN `guest_expires_at` DATETIME NULL DEFAULT NULL COMMENT ''Cuenta de invitado: se borra al pasar esta fecha'' AFTER `cycle_enabled`, ADD KEY `idx_users_guest_expires` (`guest_expires_at`)', 'SELECT ''La columna guest_expires_at ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
