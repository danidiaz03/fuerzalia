-- =====================================================================
-- Fuerzalia - Migración: comidas descritas en texto libre.
--
-- Solo para instalaciones que YA tenían la base de datos creada antes de
-- esta versión. Si vas a instalar desde cero, no la necesitas: schema.sql
-- ya incluye este cambio.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar.
-- Se puede ejecutar más de una vez sin problema: MODIFY no falla si la
-- columna ya tiene esos valores.
--
-- Los tipos de petición a la IA 'text_meal' y 'label' ya los añadió la
-- migración 2026-09-11-tipos-ia-ampliados.sql.
-- =====================================================================

-- Nuevo origen para las entradas del diario que la IA estimó a partir de
-- una descripción escrita («dos huevos, una tostada con aceite…»), para
-- distinguirlas de las que salen de una foto.
ALTER TABLE `meal_entries`
    MODIFY `source` ENUM('manual','recipe','diet_plan','ai_photo','ai_text','quick') NOT NULL DEFAULT 'manual';
