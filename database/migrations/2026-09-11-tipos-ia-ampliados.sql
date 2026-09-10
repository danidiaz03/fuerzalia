-- =====================================================================
-- Fuerzalia - Migración: nuevos tipos de petición a la IA.
--   text_meal  comida descrita en texto libre
--   label      foto de una etiqueta nutricional → alimento propio
--   routine    rutina de entrenamiento generada
--   coach      resumen/coach semanal
-- Solo para instalaciones existentes; schema.sql ya lo incluye.
-- Se puede ejecutar más de una vez.
-- =====================================================================

ALTER TABLE `ai_conversations`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach') NOT NULL DEFAULT 'chat';

ALTER TABLE `ai_usage_daily`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach') NOT NULL;
