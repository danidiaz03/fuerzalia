-- =====================================================================
-- Fuerzalia - Migración: metas explícitas e informe mensual
--
--   goals            metas del usuario (peso, 1RM, entrenos/semana, racha,
--                     cintura o un número personalizado) con su progreso
--                     y proyección.
--   goal_checkins     valores manuales de progreso para metas 'custom_number'
--                     (las demás se calculan solas a partir de los datos
--                     ya existentes: peso, récords, entrenos...).
--   shared_reports    qué informes mensuales ha compartido un usuario con
--                     su entrenador (para que este los vea en la ficha).
--
-- Solo para instalaciones que YA tenían la base de datos creada. Desde
-- cero no hace falta: schema.sql ya incluye todo esto.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `goals` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `kind`           ENUM('weight','exercise_weight','e1rm','workouts_per_week','streak','waist_cm','custom_number') NOT NULL,
    `exercise_id`    INT UNSIGNED NULL DEFAULT NULL,
    `label`          VARCHAR(150) NULL DEFAULT NULL,
    `unit`           VARCHAR(20) NOT NULL DEFAULT '',
    `target_value`   DECIMAL(10,2) NOT NULL,
    `start_value`    DECIMAL(10,2) NULL DEFAULT NULL,
    `start_date`     DATE NOT NULL,
    `target_date`    DATE NULL DEFAULT NULL,
    `status`         ENUM('active','achieved','missed','abandoned') NOT NULL DEFAULT 'active',
    `achieved_at`    DATETIME NULL DEFAULT NULL,
    `last_alert_at`  DATE NULL DEFAULT NULL,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_goals_user_status` (`user_id`, `status`),
    KEY `idx_goals_exercise` (`exercise_id`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_goals_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `goal_checkins` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `goal_id`    INT UNSIGNED NOT NULL,
    `checked_on` DATE NOT NULL,
    `value`      DECIMAL(10,2) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_goal_checkins` (`goal_id`, `checked_on`),
    KEY `idx_goal_checkins_goal` (`goal_id`, `checked_on`),
    CONSTRAINT `fk_goal_checkins_goal`
        FOREIGN KEY (`goal_id`) REFERENCES `goals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shared_reports` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `coach_id`      INT UNSIGNED NOT NULL,
    `report_month`  CHAR(7) NOT NULL COMMENT 'aaaa-mm',
    `shared_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_shared_reports` (`user_id`, `coach_id`, `report_month`),
    KEY `idx_shared_reports_coach` (`coach_id`, `shared_at`),
    CONSTRAINT `fk_shared_reports_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_shared_reports_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
