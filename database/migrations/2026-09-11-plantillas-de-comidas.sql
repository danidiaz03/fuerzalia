-- =====================================================================
-- Fuerzalia - Migración: plantillas de comidas («mi desayuno de siempre»).
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estas tablas.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada de lo que ya
-- tengas: solo añade dos tablas.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. meal_templates: una comida guardada para repetirla con un toque.
--
-- La plantilla NO guarda macros: al aplicarla se recalculan con los datos
-- actuales del alimento o la receta, igual que si los añadieras a mano.
-- meal_type es la comida por defecto (se puede aplicar a cualquier otra).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meal_templates` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `name`       VARCHAR(120) NOT NULL,
    `meal_type`  ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'breakfast'
                 COMMENT 'Comida por defecto al aplicarla',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_templates_user` (`user_id`, `name`),
    CONSTRAINT `fk_meal_templates_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. meal_template_items: las filas de cada plantilla.
--
-- Cada fila apunta a un alimento (con gramos) o a una receta (con
-- raciones). Si el alimento o la receta se borran, la fila se queda con
-- los dos a NULL (ON DELETE SET NULL): al aplicar la plantilla se salta
-- y se avisa, y label conserva el nombre para poder mostrarlo.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meal_template_items` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `template_id` INT UNSIGNED NOT NULL,
    `food_id`     INT UNSIGNED NULL DEFAULT NULL,
    `recipe_id`   INT UNSIGNED NULL DEFAULT NULL,
    `label`       VARCHAR(180) NOT NULL COMMENT 'Nombre en el momento de guardar',
    `quantity_g`  DECIMAL(7,2) NULL DEFAULT NULL COMMENT 'Gramos si es alimento',
    `servings`    DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Raciones si es receta',
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_template_items_template` (`template_id`, `position`),
    KEY `idx_meal_template_items_food` (`food_id`),
    KEY `idx_meal_template_items_recipe` (`recipe_id`),
    CONSTRAINT `fk_meal_template_items_template`
        FOREIGN KEY (`template_id`) REFERENCES `meal_templates` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_template_items_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_meal_template_items_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
