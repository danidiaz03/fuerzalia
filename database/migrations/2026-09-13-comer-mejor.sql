-- =====================================================================
-- Fuerzalia - Migración: comer mejor sin pensar tanto.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya lo incluye todo.
--
-- Qué añade:
--   1. meal_plan_slots   -> el planificador semanal de menús
--   2. recipe_batches    -> batch cooking: raciones cocinadas que quedan
--   3. food_portions     -> porciones reales («1 huevo M» = 60 g)
--   4. stimulant_logs    -> cafeína y alcohol
--   5. meal_entries      -> status ('logged'/'planned'), porción usada y
--                           el origen 'estimate' (plato de restaurante)
--   6. meal_template_items -> la porción que se usó al guardar
--   7. user_profiles     -> weekly_budget (repartir calorías por semana)
--   8. Catálogo inicial de porciones comunes para alimentos genéricos
--
-- Se puede ejecutar más de una vez: las tablas llevan CREATE TABLE IF
-- NOT EXISTS y cada ALTER se prepara solo si la columna no está todavía
-- (se consulta information_schema). Sin procedimientos almacenados a
-- propósito: en hosting compartido el usuario de la base no siempre
-- puede crearlos.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos >
-- Importar > elegir este archivo > Continuar.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Planificador semanal: una casilla por día y comida
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `meal_plan_slots` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `plan_date`   DATE         NOT NULL,
    `meal_type`   ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'lunch',
    `recipe_id`   INT UNSIGNED NULL DEFAULT NULL,
    `template_id` INT UNSIGNED NULL DEFAULT NULL,
    `food_id`     INT UNSIGNED NULL DEFAULT NULL,
    `label`       VARCHAR(180) NOT NULL,
    `servings`    DECIMAL(5,2) NULL DEFAULT NULL,
    `quantity_g`  DECIMAL(7,2) NULL DEFAULT NULL,
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `sent_on`     DATE NULL DEFAULT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_plan_slots_user_date` (`user_id`, `plan_date`, `meal_type`, `position`),
    KEY `idx_meal_plan_slots_recipe` (`recipe_id`),
    KEY `idx_meal_plan_slots_template` (`template_id`),
    KEY `idx_meal_plan_slots_food` (`food_id`),
    CONSTRAINT `fk_meal_plan_slots_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_template`
        FOREIGN KEY (`template_id`) REFERENCES `meal_templates` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Batch cooking: «cocinada el lunes, quedan 3 raciones»
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recipe_batches` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `recipe_id`      INT UNSIGNED NOT NULL,
    `cooked_on`      DATE         NOT NULL,
    `servings_total` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `servings_left`  DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_batches_user` (`user_id`, `recipe_id`, `cooked_on`),
    KEY `idx_recipe_batches_recipe` (`recipe_id`),
    CONSTRAINT `fk_recipe_batches_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipe_batches_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Porciones reales de un alimento
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `food_portions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `food_id`    INT UNSIGNED NOT NULL,
    `label`      VARCHAR(60)  NOT NULL,
    `grams`      DECIMAL(7,2) NOT NULL DEFAULT 100.00,
    `is_default` TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_food_portions_label` (`food_id`, `label`),
    KEY `idx_food_portions_food` (`food_id`, `is_default`),
    CONSTRAINT `fk_food_portions_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Cafeína y alcohol
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stimulant_logs` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `log_date`      DATE     NOT NULL,
    `logged_at`     DATETIME NOT NULL,
    `kind`          ENUM('caffeine','alcohol') NOT NULL DEFAULT 'caffeine',
    `label`         VARCHAR(60)  NOT NULL,
    `amount`        DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `unit`          VARCHAR(16)  NOT NULL DEFAULT 'mg',
    `kcal`          DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `meal_entry_id` INT UNSIGNED NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_stimulant_logs_user_date` (`user_id`, `log_date`, `kind`),
    KEY `idx_stimulant_logs_entry` (`meal_entry_id`),
    CONSTRAINT `fk_stimulant_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_stimulant_logs_entry`
        FOREIGN KEY (`meal_entry_id`) REFERENCES `meal_entries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. meal_entries: estado, porción usada y origen 'estimate'
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'status'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `status` ENUM(''logged'',''planned'') NOT NULL DEFAULT ''logged'' COMMENT ''planned = viene del planificador y no cuenta hasta confirmarla'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'portion_label'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `portion_label` VARCHAR(60) NULL DEFAULT NULL COMMENT ''Porción usada al registrar, p. ej. "1 huevo M"'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_entries' AND COLUMN_NAME = 'portion_units'),
    'DO 0',
    'ALTER TABLE `meal_entries` ADD COLUMN `portion_units` DECIMAL(6,2) NULL DEFAULT NULL COMMENT ''Cuántas porciones de esas'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `meal_entries`
    MODIFY `source` ENUM('manual','recipe','diet_plan','ai_photo','ai_text','quick','estimate') NOT NULL DEFAULT 'manual';

-- ---------------------------------------------------------------------
-- 6. meal_template_items: la porción que se usó
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_template_items' AND COLUMN_NAME = 'portion_label'),
    'DO 0',
    'ALTER TABLE `meal_template_items` ADD COLUMN `portion_label` VARCHAR(60) NULL DEFAULT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meal_template_items' AND COLUMN_NAME = 'portion_units'),
    'DO 0',
    'ALTER TABLE `meal_template_items` ADD COLUMN `portion_units` DECIMAL(6,2) NULL DEFAULT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 7. user_profiles: repartir las calorías por semana
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'weekly_budget'),
    'DO 0',
    'ALTER TABLE `user_profiles` ADD COLUMN `weekly_budget` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = presupuesto semanal en vez de objetivo diario fijo'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 8. Catálogo inicial de porciones comunes
--
-- Se aplican a los alimentos GENÉRICOS (los de la semilla, user_id NULL)
-- cuyo nombre contiene la palabra clave. Si el alimento no existe en
-- esta instalación, simplemente no se inserta nada.
-- INSERT IGNORE + la clave única (food_id, label) hacen la migración
-- repetible sin duplicar.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `food_portions` (`food_id`, `label`, `grams`, `is_default`)
SELECT f.`id`, p.`label`, p.`grams`, p.`is_default`
FROM `foods` f
INNER JOIN (
    SELECT 'huevo'      AS needle, '1 huevo M'            AS label,  60.00 AS grams, 1 AS is_default
    UNION ALL SELECT 'huevo',      '1 huevo L',            73.00, 0
    UNION ALL SELECT 'pan',        '1 rebanada',           30.00, 1
    UNION ALL SELECT 'aceite',     '1 cucharada',          14.00, 1
    UNION ALL SELECT 'aceite',     '1 cucharadita',         5.00, 0
    UNION ALL SELECT 'platano',    '1 plátano mediano',   118.00, 1
    UNION ALL SELECT 'plátano',    '1 plátano mediano',   118.00, 1
    UNION ALL SELECT 'yogur',      '1 yogur',             125.00, 1
    UNION ALL SELECT 'leche',      '1 vaso',              200.00, 1
    UNION ALL SELECT 'arroz',      '1 taza cocido',       180.00, 1
    UNION ALL SELECT 'manzana',    '1 manzana mediana',   150.00, 1
    UNION ALL SELECT 'naranja',    '1 naranja mediana',   160.00, 1
    UNION ALL SELECT 'almendra',   '1 puñado',             25.00, 1
    UNION ALL SELECT 'nuez',       '1 puñado',             25.00, 1
    UNION ALL SELECT 'atun',       '1 lata escurrida',     52.00, 1
    UNION ALL SELECT 'atún',       '1 lata escurrida',     52.00, 1
    UNION ALL SELECT 'pechuga',    '1 filete',            120.00, 1
    UNION ALL SELECT 'avena',      '1 taza',               80.00, 1
    UNION ALL SELECT 'patata',     '1 patata mediana',    170.00, 1
    UNION ALL SELECT 'tomate',     '1 tomate mediano',    123.00, 1
) p ON f.`name` LIKE CONCAT('%', p.`needle`, '%')
WHERE f.`user_id` IS NULL;

-- Fin de la migración.
