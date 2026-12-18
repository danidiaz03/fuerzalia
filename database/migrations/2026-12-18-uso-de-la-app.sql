-- Para qué usa cada persona Fuerzalia (paso «¿Para qué vas a usar
-- Fuerzalia?» antes de la bienvenida): 'self' entrenar yo, 'coach' llevar
-- a mis clientes, 'both' las dos cosas. NULL = aún no lo ha dicho (las
-- cuentas de antes siguen igual: no se les pregunta).
-- Idempotente: se puede importar más de una vez sin efecto.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'usage_mode');
SET @sql := IF(@col = 0, 'ALTER TABLE `user_profiles` ADD COLUMN `usage_mode` ENUM(''self'',''coach'',''both'') NULL DEFAULT NULL COMMENT ''Para qué usa la app: self, coach o both; NULL = sin elegir'' AFTER `onboarded_at`', 'SELECT ''La columna usage_mode ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
