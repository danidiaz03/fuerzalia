-- =====================================================================
-- Fuerzalia - Migración: amigos, rutinas compartidas y medios de ejercicios.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada de lo que ya
-- tengas: solo añade dos tablas y tres columnas.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y las columnas se añaden con un ALTER preparado que solo
-- se ejecuta si la columna no está (MySQL no admite ADD COLUMN IF NOT
-- EXISTS). No se usan procedimientos almacenados a propósito: en hosting
-- compartido el usuario de la base de datos no siempre puede crearlos.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Amistades
--
-- Una sola fila por pareja de usuarios, con la dirección de quien mandó la
-- solicitud. El par inverso (B -> A cuando ya existe A -> B) se comprueba
-- en el modelo, porque un índice UNIQUE no puede mirar las dos columnas
-- en los dos órdenes a la vez.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `friendships` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requester_id` INT UNSIGNED NOT NULL COMMENT 'Quien envía la solicitud',
    `addressee_id` INT UNSIGNED NOT NULL COMMENT 'Quien la recibe',
    `status`       ENUM('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
    `responded_at` DATETIME  NULL DEFAULT NULL COMMENT 'Cuándo se aceptó o rechazó',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_friendships_pair` (`requester_id`, `addressee_id`),
    KEY `idx_friendships_addressee` (`addressee_id`, `status`),
    KEY `idx_friendships_requester` (`requester_id`, `status`),
    CONSTRAINT `chk_friendships_distintos` CHECK (`requester_id` <> `addressee_id`),
    CONSTRAINT `fk_friendships_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_friendships_addressee`
        FOREIGN KEY (`addressee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Rutinas compartidas
--
-- Compartir es dar acceso de lectura a un amigo concreto. La rutina no se
-- copia: el amigo la ve tal y como está y, si le interesa, la duplica en
-- su cuenta (y entonces ya es suya y puede tocarla sin afectar al original).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `routine_shares` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `routine_id`     INT UNSIGNED NOT NULL,
    `owner_id`       INT UNSIGNED NOT NULL COMMENT 'Dueño de la rutina, desnormalizado para filtrar rápido',
    `shared_with_id` INT UNSIGNED NOT NULL,
    `message`        VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nota opcional al compartir',
    `copied_at`      DATETIME  NULL DEFAULT NULL COMMENT 'Cuándo la duplicó el amigo, si lo hizo',
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_routine_shares_destino` (`routine_id`, `shared_with_id`),
    KEY `idx_routine_shares_destino` (`shared_with_id`, `created_at`),
    KEY `idx_routine_shares_owner` (`owner_id`),
    CONSTRAINT `chk_routine_shares_distintos` CHECK (`owner_id` <> `shared_with_id`),
    CONSTRAINT `fk_routine_shares_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routine_shares_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routine_shares_destino`
        FOREIGN KEY (`shared_with_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Imagen o GIF demostrativo de cada ejercicio
--
-- media_url y media_url_alt guardan una ruta relativa dentro de /public
-- (por ejemplo uploads/ejercicios/ej-12-a1b2c3.gif) o una URL https.
-- Con las dos rellenas se alternan para animar el movimiento; con un GIF
-- basta la primera. media_credit es la atribución cuando la licencia de
-- la imagen la exige.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exercises' AND COLUMN_NAME = 'media_url'),
    'DO 0',
    'ALTER TABLE `exercises` ADD COLUMN `media_url` VARCHAR(255) NULL DEFAULT NULL COMMENT ''Ruta dentro de /public o URL https'' AFTER `notes`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exercises' AND COLUMN_NAME = 'media_url_alt'),
    'DO 0',
    'ALTER TABLE `exercises` ADD COLUMN `media_url_alt` VARCHAR(255) NULL DEFAULT NULL COMMENT ''Segundo fotograma: con los dos se anima el movimiento'' AFTER `media_url`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exercises' AND COLUMN_NAME = 'media_credit'),
    'DO 0',
    'ALTER TABLE `exercises` ADD COLUMN `media_credit` VARCHAR(180) NULL DEFAULT NULL COMMENT ''Autor y licencia, cuando la imagen los exige'' AFTER `media_url_alt`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
