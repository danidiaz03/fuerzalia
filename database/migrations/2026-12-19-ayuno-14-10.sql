-- =====================================================================
-- Fuerzalia - Migración: protocolo de ayuno 14:10 («suave»)
--
--   users.fasting_protocol   añade '14_10' a los valores del ENUM
--
-- MODIFY COLUMN con la lista completa: se puede ejecutar más de una vez
-- sin efecto y no cambia el valor de ninguna fila existente.
-- Desde cero no hace falta: schema.sql ya lo incluye.
-- =====================================================================

ALTER TABLE `users`
    MODIFY COLUMN `fasting_protocol` ENUM('none','14_10','16_8','18_6','20_4','custom') NOT NULL DEFAULT 'none';
