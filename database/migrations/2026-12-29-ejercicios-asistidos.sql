-- Máquinas asistidas (dominadas y fondos): el peso que se pone AYUDA, así
-- que no son kilos levantados y menos es mejor.
--
--  - exercises.is_assisted: 1 = el peso de la máquina es ayuda.
--  - workout_sets.assist_kg: la ayuda de esa serie. En esas series
--    weight_kg queda a 0, y por eso ni suman volumen ni dan récord de peso.
--  - personal_records.kind 'assist': la vez que menos ayuda has usado.
--
-- Idempotente: se puede importar más de una vez sin efecto (MySQL y MariaDB).
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exercises' AND COLUMN_NAME = 'is_assisted');
SET @sql := IF(@col = 0, 'ALTER TABLE `exercises` ADD COLUMN `is_assisted` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = el peso de la máquina ayuda: menos es mejor'' AFTER `is_unilateral`', 'SELECT ''La columna is_assisted ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workout_sets' AND COLUMN_NAME = 'assist_kg');
SET @sql := IF(@col = 0, 'ALTER TABLE `workout_sets` ADD COLUMN `assist_kg` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Ayuda de la máquina asistida; NULL = ejercicio sin ayuda'' AFTER `weight_kg`', 'SELECT ''La columna assist_kg ya existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE `personal_records` MODIFY COLUMN `kind` ENUM('weight','e1rm','volume','rm1','rm3','rm5','rm10','assist') NOT NULL;

INSERT INTO `exercises` (`user_id`, `name`, `muscle_group`, `equipment`, `is_custom`, `is_unilateral`, `is_assisted`) VALUES
(NULL, 'Dominadas asistidas en máquina', 'back', 'machine', 0, 0, 1),
(NULL, 'Fondos asistidos en máquina', 'chest', 'machine', 0, 0, 1)
ON DUPLICATE KEY UPDATE
    `muscle_group` = VALUES(`muscle_group`),
    `equipment`    = VALUES(`equipment`),
    `is_assisted`  = VALUES(`is_assisted`);
