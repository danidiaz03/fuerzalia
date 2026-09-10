-- =====================================================================
-- Fuerzalia - Migración: resumen semanal por email y logros.
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. No borra ni recrea nada: añade una
-- columna y dos tablas.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS y la columna se añade con un ALTER preparado que solo se
-- ejecuta si no existe (MySQL no admite ADD COLUMN IF NOT EXISTS). No se
-- usan procedimientos almacenados a propósito: en hosting compartido el
-- usuario de la base de datos no siempre puede crearlos.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Preferencia: ¿quiere recibir el resumen semanal por correo?
--    Activada por defecto; se desactiva desde Perfil > Avisos o con el
--    enlace de baja que lleva el propio correo.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_profiles' AND COLUMN_NAME = 'weekly_email'),
    'DO 0',
    'ALTER TABLE `user_profiles` ADD COLUMN `weekly_email` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''1 = recibe el resumen semanal por correo'' AFTER `macros_manual`'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. weekly_reports: qué semana se le ha enviado ya a cada usuario.
--    El índice UNIQUE es lo que hace idempotente al script del cron: si
--    se ejecuta dos veces la misma semana, la segunda no envía nada.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `weekly_reports` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `week_start`  DATE         NOT NULL COMMENT 'Lunes de la semana resumida',
    `sent_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_weekly_reports_user_week` (`user_id`, `week_start`),
    CONSTRAINT `fk_weekly_reports_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. achievements: logros conseguidos. El catálogo (título, descripción,
--    icono y condición) vive en app/services/AchievementService.php; aquí
--    solo se guarda el código y cuándo se logró. meta guarda el dato que
--    lo disparó (el ejercicio del récord, los días de racha...).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `achievements` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `code`        VARCHAR(40)  NOT NULL COMMENT 'Clave del catálogo: primer_entreno, racha_7...',
    `earned_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `meta`        JSON         NULL DEFAULT NULL COMMENT 'Detalle que lo disparó',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_achievements_user_code` (`user_id`, `code`),
    CONSTRAINT `fk_achievements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
