-- =====================================================================
-- Fuerzalia - Migración: infraestructura (caché de búsqueda de alimentos,
-- cola de trabajos, registro de auditoría y límite de peticiones).
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar. Son solo tablas nuevas (CREATE TABLE
-- IF NOT EXISTS): no toca ni borra nada existente y se puede ejecutar más
-- de una vez sin romper nada.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. food_search_cache: repetir una búsqueda idéntica en Open Food Facts
--    no vuelve a salir a internet durante 24 horas. query_hash es un
--    sha1() del texto normalizado (minúsculas, sin espacios de sobra).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `food_search_cache` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `query_hash`    CHAR(40)     NOT NULL,
    `query_text`    VARCHAR(160) NOT NULL COMMENT 'Tal cual se buscó, solo para depurar desde /admin',
    `results_json`  MEDIUMTEXT   NOT NULL COMMENT 'IDs locales resultantes, ya guardados en foods',
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_food_search_cache_hash` (`query_hash`),
    KEY `idx_food_search_cache_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. food_search_stats: una fila por día con cuántas búsquedas de
--    alimentos se resolvieron sin salir a la red (local o caché de 24h)
--    y cuántas tuvieron que llamar a Open Food Facts. Con esto /admin
--    calcula el % de búsquedas resueltas sin red.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `food_search_stats` (
    `stat_date`      DATE NOT NULL,
    `local_count`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Resueltas con la base local o la caché de 24h',
    `network_count`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tuvieron que llamar a Open Food Facts',
    PRIMARY KEY (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. jobs: cola de trabajos en segundo plano (JobQueue). Ver
--    app/core/JobQueue.php y database/cron/trabajos.php.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue`         VARCHAR(60)  NOT NULL DEFAULT 'default',
    `payload`       MEDIUMTEXT   NOT NULL COMMENT 'JSON con los datos del trabajo',
    `attempts`      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `available_at`  DATETIME     NOT NULL COMMENT 'A partir de cuándo se puede reservar (reintentos con espera)',
    `reserved_at`   DATETIME     NULL DEFAULT NULL COMMENT 'Bloqueo optimista: NULL = libre',
    `completed_at`  DATETIME     NULL DEFAULT NULL,
    `failed_at`     DATETIME     NULL DEFAULT NULL COMMENT 'NULL hasta agotar los 3 intentos',
    `error`         TEXT         NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_jobs_queue_pending` (`queue`, `reserved_at`, `completed_at`, `failed_at`, `available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. audit_log: quién hizo qué. Ver app/core/Audit.php. user_id/actor_id
--    van a NULL si se borra la cuenta (ON DELETE SET NULL): el hecho de
--    que ocurrió se queda en el registro aunque la cuenta ya no exista.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NULL DEFAULT NULL COMMENT 'A quién afecta',
    `actor_id`     INT UNSIGNED NULL DEFAULT NULL COMMENT 'Quién lo hizo; NULL = el propio sistema/cron',
    `action`       VARCHAR(60)  NOT NULL,
    `subject_type` VARCHAR(60)  NULL DEFAULT NULL,
    `subject_id`   INT UNSIGNED NULL DEFAULT NULL,
    `ip`           VARCHAR(45)  NULL DEFAULT NULL,
    `user_agent`   VARCHAR(255) NULL DEFAULT NULL,
    `meta`         TEXT         NULL DEFAULT NULL COMMENT 'JSON con detalles adicionales, sin secretos',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_log_user` (`user_id`, `created_at`),
    KEY `idx_audit_log_actor` (`actor_id`, `created_at`),
    KEY `idx_audit_log_action` (`action`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND CONSTRAINT_NAME = 'fk_audit_log_user'),
    'DO 0',
    'ALTER TABLE `audit_log` ADD CONSTRAINT `fk_audit_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND CONSTRAINT_NAME = 'fk_audit_log_actor'),
    'DO 0',
    'ALTER TABLE `audit_log` ADD CONSTRAINT `fk_audit_log_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 5. rate_limits: límite de peticiones por IP y por ruta (RateLimiter).
--    Una fila por intento; se cuenta cuántas hay en la ventana de tiempo.
--    Complementa a login_attempts (que ya frena la fuerza bruta por
--    email+IP contra el login).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rate_limits` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bucket`     VARCHAR(190) NOT NULL COMMENT 'Ej: "login:ip:1.2.3.4", "api:ip:1.2.3.4"',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rate_limits_bucket_date` (`bucket`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
