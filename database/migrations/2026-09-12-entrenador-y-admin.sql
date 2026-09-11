-- =====================================================================
-- Fuerzalia - Migración: modo entrenador y panel de administración.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada: añade tres
-- columnas y dos tablas.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y cada columna se añade con un ALTER preparado que solo se
-- ejecuta si no existe (MySQL no admite ADD COLUMN IF NOT EXISTS). No se
-- usan procedimientos almacenados a propósito: en hosting compartido el
-- usuario de la base de datos no siempre puede crearlos.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. users.role: qué puede hacer cada cuenta.
--    'user'  = cuenta normal (todas, por defecto)
--    'coach' = además ve el apartado Clientes
--    'admin' = además ve /admin
--    Para hacerte admin, ejecuta en phpMyAdmin:
--      UPDATE users SET role = 'admin' WHERE email = 'tu@email.com';
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'),
    'DO 0',
    'ALTER TABLE `users` ADD COLUMN `role` ENUM(''user'',''coach'',''admin'') NOT NULL DEFAULT ''user'' COMMENT ''user = normal; coach = ve Clientes; admin = ve /admin'' AFTER `is_active`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. routines.assigned_by / diet_plans.assigned_by: quién asignó esta
--    copia. NULL = la hizo su propio dueño. Es una copia de verdad: el
--    cliente puede editarla y borrarla, y el entrenador no la toca.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND COLUMN_NAME = 'assigned_by'),
    'DO 0',
    'ALTER TABLE `routines` ADD COLUMN `assigned_by` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Entrenador que asignó esta copia; NULL = propia'' AFTER `is_active`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routines' AND CONSTRAINT_NAME = 'fk_routines_assigned_by'),
    'DO 0',
    'ALTER TABLE `routines` ADD CONSTRAINT `fk_routines_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diet_plans' AND COLUMN_NAME = 'assigned_by'),
    'DO 0',
    'ALTER TABLE `diet_plans` ADD COLUMN `assigned_by` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Entrenador que asignó esta copia; NULL = propio'' AFTER `status`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diet_plans' AND CONSTRAINT_NAME = 'fk_diet_plans_assigned_by'),
    'DO 0',
    'ALTER TABLE `diet_plans` ADD CONSTRAINT `fk_diet_plans_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 3. coach_clients: la relación entrenador -> cliente.
--    Nace en 'pending' cuando el entrenador invita; el cliente la acepta
--    desde su inicio ('active') o la corta cuando quiera ('ended'). No se
--    borra la fila al cortar: así el cliente ve que hubo una relación y
--    el entrenador no puede volver a invitar en bucle sin que se note.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coach_clients` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`    INT UNSIGNED NOT NULL,
    `client_id`   INT UNSIGNED NOT NULL,
    `status`      ENUM('pending','active','ended') NOT NULL DEFAULT 'pending',
    `invited_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at` DATETIME     NULL DEFAULT NULL,
    `notes`       TEXT         NULL DEFAULT NULL COMMENT 'Notas privadas del entrenador; el cliente no las ve',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_clients_pair` (`coach_id`, `client_id`),
    KEY `idx_coach_clients_client` (`client_id`, `status`),
    CONSTRAINT `fk_coach_clients_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_clients_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. coach_messages: la nota que el entrenador deja al cliente y que
--    este ve en su pantalla de inicio. Va en una tabla aparte de las
--    notas privadas de coach_clients porque esto sí lo lee el cliente.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coach_messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`   INT UNSIGNED NOT NULL,
    `client_id`  INT UNSIGNED NOT NULL,
    `body`       VARCHAR(500) NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at`    DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_coach_messages_client` (`client_id`, `created_at`),
    KEY `idx_coach_messages_coach` (`coach_id`, `client_id`, `created_at`),
    CONSTRAINT `fk_coach_messages_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_messages_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
