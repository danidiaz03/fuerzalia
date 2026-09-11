-- =====================================================================
-- Fuerzalia - Migración: cuerpo y progreso.
--
-- Añade lo necesario para el apartado /cuerpo (medidas corporales y
-- fotos de progreso privadas) y para la recalibración del objetivo
-- calórico con el gasto real observado.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya lo incluye todo.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada: solo añade
-- dos tablas y dos columnas.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y las columnas se comprueban antes de añadirlas.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. body_measurements: la cinta métrica, un registro por día.
--
-- Todas las medidas son opcionales salvo la fecha: lo normal es anotar
-- dos o tres (cintura y poco más) y no las siete. Con cuello + cintura
-- (+ cadera en mujeres) y la altura del perfil se estima el porcentaje
-- de grasa por la fórmula de la Marina de EE. UU.
--
-- Un único registro por día (índice único): si se guarda dos veces el
-- mismo día se sobrescribe, igual que en body_weights.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `body_measurements` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `measured_on` DATE         NOT NULL,
    `neck_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cuello',
    `chest_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Pecho',
    `waist_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cintura, a la altura del ombligo',
    `hips_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cadera',
    `arm_cm`      DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Brazo en contracción',
    `thigh_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Muslo',
    `calf_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Gemelo',
    `notes`       VARCHAR(255) NULL DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_body_measurements_user_date` (`user_id`, `measured_on`),
    CONSTRAINT `fk_body_measurements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. progress_photos: fotos de progreso, privadas.
--
-- El archivo vive en public/uploads/progreso/{user_id}/ con un nombre
-- aleatorio y un .htaccess que niega el acceso directo: la única forma
-- de verlas es /cuerpo/fotos/{id}/ver, que comprueba la sesión y que la
-- foto sea de quien la pide. Aquí solo se guarda la ruta relativa.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `progress_photos` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `taken_on`   DATE         NOT NULL,
    `pose`       ENUM('front','side','back') NOT NULL DEFAULT 'front'
                 COMMENT 'De frente, de perfil o de espaldas',
    `path`       VARCHAR(255) NOT NULL COMMENT 'Ruta relativa a /public',
    `notes`      VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_progress_photos_user_date` (`user_id`, `taken_on`),
    CONSTRAINT `fk_progress_photos_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. user_profiles: gasto real observado.
--
-- real_tdee_kcal guarda la última estimación de EnergyBalanceService
-- (calorías medias comidas menos el cambio de peso convertido a
-- calorías). use_real_tdee = 1 significa que el usuario pulsó «Ajustar
-- mi objetivo»: a partir de ahí los recálculos parten de esa cifra y no
-- de la teórica de Mifflin-St Jeor.
--
-- El bloque comprueba antes si la columna existe, así que la migración
-- se puede repetir sin error.
-- ---------------------------------------------------------------------
SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'user_profiles'
        AND COLUMN_NAME  = 'real_tdee_kcal') = 0,
    'ALTER TABLE `user_profiles` ADD COLUMN `real_tdee_kcal` SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT ''Gasto real estimado a partir de comidas y peso''',
    'SELECT ''La columna real_tdee_kcal ya existe'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME   = 'user_profiles'
        AND COLUMN_NAME  = 'use_real_tdee') = 0,
    'ALTER TABLE `user_profiles` ADD COLUMN `use_real_tdee` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = los objetivos parten del gasto real, no del teórico''',
    'SELECT ''La columna use_real_tdee ya existe'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
