-- =====================================================================
-- Fuerzalia - Migración: chat entrenador–cliente, programas y grupos.
--
--   coach_messages.sender_id     convierte la nota en conversación
--   coach_messages.attached_*    tarjeta adjunta (foto o entreno)
--   coach_clients.last_push_at   freno de los avisos del chat
--   coach_programs               programa de 4-12 semanas del entrenador
--   coach_program_weeks          qué rutina y qué nota toca cada semana
--   program_assignments          programa asignado a un cliente
--   checkins                     check-in semanal del cliente
--   groups / group_members       grupos privados
--   group_posts / _likes         tablón del grupo
--   challenges.group_id          retos de grupo
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya lo incluye todo.
-- Se puede ejecutar más de una vez (CREATE TABLE IF NOT EXISTS y columnas
-- comprobadas antes de añadirse, igual que el resto de migraciones).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. El chat: coach_messages pasa a ser bidireccional.
--    sender_id NULL = mensaje antiguo, escrito por el entrenador.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_messages' AND COLUMN_NAME = 'sender_id'),
    'DO 0',
    'ALTER TABLE `coach_messages` ADD COLUMN `sender_id` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Quién escribió; NULL = notas antiguas del entrenador'' AFTER `client_id`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_messages' AND COLUMN_NAME = 'attached_kind'),
    'DO 0',
    'ALTER TABLE `coach_messages` ADD COLUMN `attached_kind` ENUM(''none'',''photo'',''workout'') NOT NULL DEFAULT ''none'' COMMENT ''Tarjeta adjunta al mensaje'' AFTER `body`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_messages' AND COLUMN_NAME = 'attached_id'),
    'DO 0',
    'ALTER TABLE `coach_messages` ADD COLUMN `attached_id` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Id de la foto de progreso o del entreno adjunto'' AFTER `attached_kind`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- El cuerpo puede ir vacío si el mensaje es solo una tarjeta adjunta.
ALTER TABLE `coach_messages` MODIFY COLUMN `body` VARCHAR(1000) NOT NULL DEFAULT '';

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_clients' AND COLUMN_NAME = 'last_push_at'),
    'DO 0',
    'ALTER TABLE `coach_clients` ADD COLUMN `last_push_at` DATETIME NULL DEFAULT NULL COMMENT ''Último aviso push del chat; como mucho uno cada 10 minutos'' AFTER `notes`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. Programas del entrenador
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coach_programs` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`    INT UNSIGNED NOT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `weeks`       TINYINT UNSIGNED NOT NULL DEFAULT 4 COMMENT 'Entre 4 y 12',
    `description` TEXT NULL DEFAULT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_coach_programs_coach` (`coach_id`),
    CONSTRAINT `fk_coach_programs_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coach_program_weeks` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `program_id`       INT UNSIGNED NOT NULL,
    `week_number`      TINYINT UNSIGNED NOT NULL,
    `routine_id`       INT UNSIGNED NULL DEFAULT NULL COMMENT 'Plantilla del entrenador que se copiará esa semana',
    `diet_plan_id`     INT UNSIGNED NULL DEFAULT NULL,
    `progression_note` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ej.: +2,5 kg en básicos',
    `checkin_required` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_program_weeks` (`program_id`, `week_number`),
    CONSTRAINT `fk_coach_program_weeks_program`
        FOREIGN KEY (`program_id`) REFERENCES `coach_programs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_program_weeks_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_coach_program_weeks_plan`
        FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `program_assignments` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `program_id`       INT UNSIGNED NOT NULL,
    `client_id`        INT UNSIGNED NOT NULL,
    `started_on`       DATE NOT NULL,
    `current_week`     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `status`           ENUM('active','finished','cancelled') NOT NULL DEFAULT 'active',
    `last_advanced_on` DATE NULL DEFAULT NULL COMMENT 'Última vez que el cron avanzó de semana',
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_program_assignments_client` (`client_id`, `status`),
    KEY `idx_program_assignments_program` (`program_id`),
    CONSTRAINT `fk_program_assignments_program`
        FOREIGN KEY (`program_id`) REFERENCES `coach_programs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_program_assignments_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `checkins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id` INT UNSIGNED NOT NULL,
    `week_number`   TINYINT UNSIGNED NOT NULL,
    `weight_kg`     DECIMAL(5,2) NULL DEFAULT NULL,
    `energy`        TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `sleep`         TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `hunger`        TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `adherence`     TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `notes`         TEXT NULL DEFAULT NULL,
    `photo_ids`     JSON NULL DEFAULT NULL COMMENT 'Ids de progress_photos que el cliente adjunta',
    `submitted_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_checkins_week` (`assignment_id`, `week_number`),
    CONSTRAINT `fk_checkins_assignment`
        FOREIGN KEY (`assignment_id`) REFERENCES `program_assignments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Grupos
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `groups` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id`    INT UNSIGNED NOT NULL,
    `name`        VARCHAR(80) NOT NULL,
    `slug`        VARCHAR(60) NOT NULL,
    `description` VARCHAR(300) NULL DEFAULT NULL,
    `visibility`  ENUM('private','link') NOT NULL DEFAULT 'private'
                  COMMENT 'private = solo por invitación; link = cualquiera con el enlace puede entrar',
    `invite_code` VARCHAR(20) NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_groups_slug` (`slug`),
    UNIQUE KEY `uq_groups_invite_code` (`invite_code`),
    KEY `idx_groups_owner` (`owner_id`),
    CONSTRAINT `fk_groups_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_members` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id`        INT UNSIGNED NOT NULL,
    `user_id`         INT UNSIGNED NOT NULL,
    `role`            ENUM('owner','admin','member') NOT NULL DEFAULT 'member',
    `show_in_ranking` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = no quiero salir en el ranking del grupo',
    `joined_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_group_members` (`group_id`, `user_id`),
    KEY `idx_group_members_user` (`user_id`),
    CONSTRAINT `fk_group_members_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_members_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_posts` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id`      INT UNSIGNED NOT NULL,
    `user_id`       INT UNSIGNED NOT NULL,
    `body`          VARCHAR(1000) NOT NULL DEFAULT '',
    `attached_kind` ENUM('none','workout','pr','share_card') NOT NULL DEFAULT 'none',
    `attached_id`   INT UNSIGNED NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_group_posts_group` (`group_id`, `created_at`),
    CONSTRAINT `fk_group_posts_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_posts_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_post_likes` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_group_post_likes` (`post_id`, `user_id`),
    CONSTRAINT `fk_group_post_likes_post`
        FOREIGN KEY (`post_id`) REFERENCES `group_posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_post_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Retos de grupo: el mismo reto de siempre, pero atado a un grupo.
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'challenges' AND COLUMN_NAME = 'group_id'),
    'DO 0',
    'ALTER TABLE `challenges` ADD COLUMN `group_id` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Reto de grupo: participan todos sus miembros'' AFTER `owner_id`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'challenges' AND INDEX_NAME = 'idx_challenges_group'),
    'DO 0',
    'ALTER TABLE `challenges` ADD KEY `idx_challenges_group` (`group_id`)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'challenges' AND CONSTRAINT_NAME = 'fk_challenges_group'),
    'DO 0',
    'ALTER TABLE `challenges` ADD CONSTRAINT `fk_challenges_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
