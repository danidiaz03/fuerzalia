-- =====================================================================
-- Fuerzalia - Migración: análisis de fotos y entradas rápidas.
--
-- Solo para instalaciones que YA tenían la base de datos creada antes de
-- esta versión. Si vas a instalar desde cero, no la necesitas: schema.sql
-- ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar.
-- Se puede ejecutar más de una vez sin problema: MODIFY no falla si la
-- columna ya tiene esos valores.
-- =====================================================================

-- Nuevo tipo de petición a la IA: analizar la foto de una comida.
ALTER TABLE `ai_conversations`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo') NOT NULL DEFAULT 'chat';

ALTER TABLE `ai_usage_daily`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo') NOT NULL;

-- Dos orígenes nuevos para las entradas del diario que no corresponden a
-- ningún alimento de la base: las estimadas a partir de una foto y las
-- tecleadas a mano con sus calorías.
ALTER TABLE `meal_entries`
    MODIFY `source` ENUM('manual','recipe','diet_plan','ai_photo','quick') NOT NULL DEFAULT 'manual';
